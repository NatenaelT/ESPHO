from pydantic import BaseModel, EmailStr, Field
from typing import Optional, List
from datetime import datetime

class UserBase(BaseModel):
    email: Optional[EmailStr] = None
    mobile_number: Optional[str] = None
    telegram_id: Optional[str] = None
    full_name: str
    preferred_language: str = "en"  # en or am

class UserCreate(UserBase):
    password: Optional[str] = None
    auth_provider: str = "email"  # email, mobile, telegram, google, linkedin

class UserLogin(BaseModel):
    identifier: str  # email, mobile, or telegram_id
    password: Optional[str] = None
    auth_provider: str = "email"

class OTPVerify(BaseModel):
    identifier: str  # email or mobile
    otp_code: str

class UserResponse(UserBase):
    id: str
    role_id: Optional[str] = None
    role_name: Optional[str] = None
    permissions: List[str] = []
    is_active: bool = True
    created_at: datetime
    
    class Config:
        from_attributes = True