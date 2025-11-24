from datetime import datetime, timedelta
from typing import Optional, Dict, Any
import secrets
import hashlib
from passlib.context import CryptContext
from jose import JWTError, jwt
import os
from database.supabase_client import get_supabase_admin
from models.user import UserCreate, UserResponse

pwd_context = CryptContext(schemes=["bcrypt"], deprecated="auto")

JWT_SECRET = os.getenv("JWT_SECRET", "your-jwt-secret-key")
ALGORITHM = "HS256"
ACCESS_TOKEN_EXPIRE_MINUTES = 60 * 24 * 7  # 7 days

class AuthService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    def hash_password(self, password: str) -> str:
        return pwd_context.hash(password)
    
    def verify_password(self, plain_password: str, hashed_password: str) -> bool:
        return pwd_context.verify(plain_password, hashed_password)
    
    def create_access_token(self, data: dict, expires_delta: Optional[timedelta] = None) -> str:
        to_encode = data.copy()
        expire = datetime.utcnow() + (expires_delta or timedelta(minutes=ACCESS_TOKEN_EXPIRE_MINUTES))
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
        expires_at = datetime.utcnow() + timedelta(minutes=10)
        
        # Delete old OTPs for this identifier
        self.supabase.table("otp_codes").delete().eq("identifier", identifier).execute()
        
        # Insert new OTP
        self.supabase.table("otp_codes").insert({
            "identifier": identifier,
            "otp_code": otp,
            "purpose": purpose,
            "expires_at": expires_at.isoformat(),
            "is_used": False
        }).execute()
        
        # TODO: Integrate actual SMS/Email service
        print(f"OTP for {identifier}: {otp}")  # For development
        return True
    
    async def verify_otp(self, identifier: str, otp_code: str) -> bool:
        """Verify OTP code"""
        result = self.supabase.table("otp_codes").select("*").eq(
            "identifier", identifier
        ).eq("otp_code", otp_code).eq("is_used", False).execute()
        
        if not result.data:
            return False
        
        otp_record = result.data[0]
        expires_at = datetime.fromisoformat(otp_record["expires_at"].replace('Z', '+00:00'))
        
        if datetime.utcnow() > expires_at:
            return False
        
        # Mark as used
        self.supabase.table("otp_codes").update({
            "is_used": True
        }).eq("id", otp_record["id"]).execute()
        
        return True
    
    async def register_user(self, user_data: UserCreate) -> Dict[str, Any]:
        """Register new user"""
        # Check if first user (becomes admin)
        users_count = self.supabase.table("users").select("id", count="exact").execute()
        is_first_user = users_count.count == 0
        
        # Get appropriate role
        if is_first_user:
            role = self.supabase.table("roles").select("*").eq("name", "admin").execute()
        else:
            role = self.supabase.table("roles").select("*").eq("name", "member").execute()
        
        role_id = role.data[0]["id"] if role.data else None
        
        # Hash password if provided
        password_hash = None
        if user_data.password:
            password_hash = self.hash_password(user_data.password)
        
        # Create user
        user_dict = {
            "email": user_data.email,
            "mobile_number": user_data.mobile_number,
            "telegram_id": user_data.telegram_id,
            "full_name": user_data.full_name,
            "password_hash": password_hash,
            "auth_provider": user_data.auth_provider,
            "preferred_language": user_data.preferred_language,
            "role_id": role_id,
            "is_active": True,
            "email_verified": user_data.auth_provider in ["google", "linkedin"],
            "mobile_verified": user_data.auth_provider == "mobile"
        }
        
        result = self.supabase.table("users").insert(user_dict).execute()
        
        if result.data:
            user = result.data[0]
            # Create access token
            token = self.create_access_token({"user_id": user["id"], "email": user.get("email")})
            return {"user": user, "token": token, "is_first_user": is_first_user}
        
        raise Exception("Failed to create user")
    
    async def login_user(self, identifier: str, password: str, auth_provider: str = "email") -> Dict[str, Any]:
        """Login user"""
        # Find user by identifier
        query = self.supabase.table("users").select("*")
        
        if auth_provider == "email":
            query = query.eq("email", identifier)
        elif auth_provider == "mobile":
            query = query.eq("mobile_number", identifier)
        elif auth_provider == "telegram":
            query = query.eq("telegram_id", identifier)
        
        result = query.execute()
        
        if not result.data:
            raise Exception("User not found")
        
        user = result.data[0]
        
        # Verify password if required
        if password and user.get("password_hash"):
            if not self.verify_password(password, user["password_hash"]):
                raise Exception("Invalid password")
        
        # Update last login
        self.supabase.table("users").update({
            "last_login": datetime.utcnow().isoformat()
        }).eq("id", user["id"]).execute()
        
        # Create token
        token = self.create_access_token({"user_id": user["id"], "email": user.get("email")})
        
        return {"user": user, "token": token}
    
    async def get_user_with_permissions(self, user_id: str) -> Optional[Dict[str, Any]]:
        """Get user with role and permissions"""
        user_result = self.supabase.table("users").select("*").eq("id", user_id).execute()
        
        if not user_result.data:
            return None
        
        user = user_result.data[0]
        
        # Get role
        if user.get("role_id"):
            role_result = self.supabase.table("roles").select("*").eq("id", user["role_id"]).execute()
            if role_result.data:
                user["role_name"] = role_result.data[0]["name"]
                
                # Get permissions
                perms_result = self.supabase.table("role_permissions").select(
                    "permission_id, permissions(name)"
                ).eq("role_id", user["role_id"]).execute()
                
                user["permissions"] = [p["permissions"]["name"] for p in perms_result.data if p.get("permissions")]
            else:
                user["permissions"] = []
        else:
            user["permissions"] = []
        
        return user

auth_service = AuthService()