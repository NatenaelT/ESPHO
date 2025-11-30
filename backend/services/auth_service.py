from datetime import datetime, timedelta, timezone
from typing import Optional, Dict, Any
import secrets
from passlib.context import CryptContext
from jose import JWTError, jwt
import os
from models.user import User, OTPCode, UserSession
from models.role import Role, Permission, RolePermission

pwd_context = CryptContext(schemes=["bcrypt"], deprecated="auto")

JWT_SECRET = os.getenv("JWT_SECRET", "your-jwt-secret-key")
ALGORITHM = "HS256"
ACCESS_TOKEN_EXPIRE_MINUTES = 60 * 24 * 7  # 7 days

class AuthService:
    def hash_password(self, password: str) -> str:
        return pwd_context.hash(password)
    
    def verify_password(self, plain_password: str, hashed_password: str) -> bool:
        return pwd_context.verify(plain_password, hashed_password)
    
    def create_access_token(self, data: dict, expires_delta: Optional[timedelta] = None) -> str:
        to_encode = data.copy()
        expire = datetime.now(timezone.utc) + (expires_delta or timedelta(minutes=ACCESS_TOKEN_EXPIRE_MINUTES))
        to_encode.update({"exp": expire})
        return jwt.encode(to_encode, JWT_SECRET, algorithm=ALGORITHM)
    
    def verify_token(self, token: str) -> Optional[Dict[str, Any]]:
        try:
            payload = jwt.decode(token, JWT_SECRET, algorithms=[ALGORITHM])
            return payload
        except JWTError:
            return None
    
    def generate_otp(self) -> str:
        """Generate 6-digit OTP"""
        return str(secrets.randbelow(1000000)).zfill(6)
    
    async def send_otp(self, identifier: str, otp: str, purpose: str = "registration"):
        """Store OTP in database (actual sending would be via SMS/Email service)"""
        expires_at = datetime.now(timezone.utc) + timedelta(minutes=10)
        
        # Delete old OTPs for this identifier
        await OTPCode.find(OTPCode.identifier == identifier).delete()
        
        # Insert new OTP
        otp_code = OTPCode(
            identifier=identifier,
            otp_code=otp,
            purpose=purpose,
            expires_at=expires_at,
            is_used=False
        )
        await otp_code.insert()
        
        # TODO: Integrate actual SMS/Email service
        print(f"OTP for {identifier}: {otp}")  # For development
        return True
    
    async def verify_otp(self, identifier: str, otp_code: str) -> bool:
        """Verify OTP code"""
        otp_record = await OTPCode.find_one(
            OTPCode.identifier == identifier,
            OTPCode.otp_code == otp_code,
            OTPCode.is_used == False
        )
        
        if not otp_record:
            return False
        
        if datetime.now(timezone.utc) > otp_record.expires_at:
            return False
        
        # Mark as used
        otp_record.is_used = True
        await otp_record.save()
        
        return True
    
    async def register_user(self, user_data) -> Dict[str, Any]:
        """Register new user"""
        # Check if first user (becomes admin)
        users_count = await User.count()
        is_first_user = users_count == 0
        
        # Get appropriate role
        if is_first_user:
            role = await Role.find_one(Role.name == "admin")
        else:
            role = await Role.find_one(Role.name == "member")
        
        role_id = role.id if role else None
        
        # Hash password if provided
        password_hash = None
        if user_data.password:
            password_hash = self.hash_password(user_data.password)
        
        # Create user
        user = User(
            email=user_data.email,
            mobile_number=user_data.mobile_number,
            telegram_id=user_data.telegram_id,
            full_name=user_data.full_name,
            password_hash=password_hash,
            auth_provider=user_data.auth_provider,
            preferred_language=user_data.preferred_language,
            role_id=role_id,
            is_active=True,
            email_verified=user_data.auth_provider in ["google", "linkedin"],
            mobile_verified=user_data.auth_provider == "mobile"
        )
        
        await user.insert()
        
        # Create access token
        token = self.create_access_token({"user_id": user.id, "email": user.email})
        
        return {
            "user": {
                "id": user.id,
                "email": user.email,
                "full_name": user.full_name,
                "role_id": user.role_id,
                "is_active": user.is_active
            },
            "token": token,
            "is_first_user": is_first_user
        }
    
    async def login_user(self, identifier: str, password: str, auth_provider: str = "email") -> Dict[str, Any]:
        """Login user"""
        # Find user by identifier
        user = None
        if auth_provider == "email":
            user = await User.find_one(User.email == identifier)
        elif auth_provider == "mobile":
            user = await User.find_one(User.mobile_number == identifier)
        elif auth_provider == "telegram":
            user = await User.find_one(User.telegram_id == identifier)
        
        if not user:
            raise Exception("User not found")
        
        # Verify password if required
        if password and user.password_hash:
            if not self.verify_password(password, user.password_hash):
                raise Exception("Invalid password")
        
        # Update last login
        user.last_login = datetime.now(timezone.utc)
        await user.save()
        
        # Create token
        token = self.create_access_token({"user_id": user.id, "email": user.email})
        
        return {
            "user": {
                "id": user.id,
                "email": user.email,
                "full_name": user.full_name,
                "role_id": user.role_id,
                "is_active": user.is_active
            },
            "token": token
        }
    
    async def get_user_with_permissions(self, user_id: str) -> Optional[Dict[str, Any]]:
        """Get user with role and permissions"""
        user = await User.find_one(User.id == user_id)
        
        if not user:
            return None
        
        user_dict = {
            "id": user.id,
            "email": user.email,
            "full_name": user.full_name,
            "role_id": user.role_id,
            "is_active": user.is_active,
            "role_name": None,
            "permissions": []
        }
        
        # Get role
        if user.role_id:
            role = await Role.find_one(Role.id == user.role_id)
            if role:
                user_dict["role_name"] = role.name
                
                # Get permissions
                role_perms = await RolePermission.find(RolePermission.role_id == user.role_id).to_list()
                permission_ids = [rp.permission_id for rp in role_perms]
                
                if permission_ids:
                    permissions = await Permission.find(Permission.id.in_(permission_ids)).to_list()
                    user_dict["permissions"] = [p.name for p in permissions]
        
        return user_dict

auth_service = AuthService()
