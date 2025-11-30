from beanie import Document
from pydantic import BaseModel, EmailStr, Field
from typing import Optional, List
from datetime import datetime, timezone
from uuid import uuid4

class User(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    email: Optional[EmailStr] = None
    mobile_number: Optional[str] = None
    telegram_id: Optional[str] = None
    full_name: str
    bio: Optional[str] = None
    password_hash: Optional[str] = None
    auth_provider: str = "email"
    preferred_language: str = "en"
    profile_image: Optional[str] = None
    cover_image: Optional[str] = None
    is_active: bool = True
    is_online: bool = False
    last_seen: Optional[datetime] = None
    email_verified: bool = False
    mobile_verified: bool = False
    role_id: Optional[str] = None
    organization: Optional[str] = None
    position: Optional[str] = None
    specialty: Optional[str] = None
    location: Optional[str] = None
    website: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    last_login: Optional[datetime] = None
    
    class Settings:
        name = "users"
        indexes = [
            "email",
            "mobile_number",
            "telegram_id",
            "role_id"
        ]

class UserSession(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    token: str
    ip_address: Optional[str] = None
    user_agent: Optional[str] = None
    device_type: Optional[str] = None
    expires_at: datetime
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "user_sessions"
        indexes = ["user_id", "token"]

class OTPCode(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    identifier: str
    otp_code: str
    purpose: str
    expires_at: datetime
    is_used: bool = False
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "otp_codes"
        indexes = ["identifier", "otp_code"]

class PasswordResetToken(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    token: str
    expires_at: datetime
    is_used: bool = False
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "password_reset_tokens"
        indexes = ["user_id", "token"]

# Pydantic models for requests/responses
class UserCreate(BaseModel):
    email: Optional[EmailStr] = None
    mobile_number: Optional[str] = None
    telegram_id: Optional[str] = None
    full_name: str
    password: Optional[str] = None
    auth_provider: str = "email"
    preferred_language: str = "en"

class UserLogin(BaseModel):
    identifier: str
    password: Optional[str] = None
    auth_provider: str = "email"

class OTPVerify(BaseModel):
    identifier: str
    otp_code: str

class UserResponse(BaseModel):
    id: str
    email: Optional[EmailStr] = None
    mobile_number: Optional[str] = None
    full_name: str
    role_id: Optional[str] = None
    role_name: Optional[str] = None
    permissions: List[str] = []
    is_active: bool = True
    created_at: datetime
    
    class Config:
        from_attributes = True