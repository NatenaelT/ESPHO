from fastapi import APIRouter, HTTPException, Depends, Body
from models.user import UserCreate, UserLogin, UserResponse, OTPVerify
from services.auth_service import auth_service
from middleware.auth_middleware import get_current_user
from typing import Dict, Any

router = APIRouter(prefix="/api/auth", tags=["Authentication"])

@router.post("/register", response_model=Dict[str, Any])
async def register(user_data: UserCreate):
    """Register new user"""
    try:
        # Validate that at least one identifier is provided
        if not user_data.email and not user_data.mobile_number and not user_data.telegram_id:
            raise HTTPException(status_code=400, detail="At least one identifier (email, mobile, or telegram) is required")
        
        # For mobile registration, send OTP
        if user_data.auth_provider == "mobile" and user_data.mobile_number:
            otp = auth_service.generate_otp()
            await auth_service.send_otp(user_data.mobile_number, otp, "registration")
            return {
                "message": "OTP sent to mobile number",
                "requires_otp": True,
                "identifier": user_data.mobile_number
            }
        
        # For email with OTP option
        if user_data.auth_provider == "email" and user_data.email and not user_data.password:
            otp = auth_service.generate_otp()
            await auth_service.send_otp(user_data.email, otp, "registration")
            return {
                "message": "OTP sent to email",
                "requires_otp": True,
                "identifier": user_data.email
            }
        
        # Direct registration (email with password, or OAuth)
        result = await auth_service.register_user(user_data)
        return {
            "message": "Registration successful",
            "user": result["user"],
            "token": result["token"],
            "is_first_user": result.get("is_first_user", False)
        }
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/verify-otp")
async def verify_otp(otp_data: OTPVerify, user_data: UserCreate = Body(...)):
    """Verify OTP and complete registration"""
    try:
        is_valid = await auth_service.verify_otp(otp_data.identifier, otp_data.otp_code)
        
        if not is_valid:
            raise HTTPException(status_code=400, detail="Invalid or expired OTP")
        
        # Complete registration
        result = await auth_service.register_user(user_data)
        return {
            "message": "Registration successful",
            "user": result["user"],
            "token": result["token"]
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/login")
async def login(login_data: UserLogin):
    """Login user"""
    try:
        # For mobile login with OTP
        if login_data.auth_provider == "mobile" and not login_data.password:
            otp = auth_service.generate_otp()
            await auth_service.send_otp(login_data.identifier, otp, "login")
            return {
                "message": "OTP sent to mobile number",
                "requires_otp": True,
                "identifier": login_data.identifier
            }
        
        result = await auth_service.login_user(
            login_data.identifier,
            login_data.password,
            login_data.auth_provider
        )
        return {
            "message": "Login successful",
            "user": result["user"],
            "token": result["token"]
        }
    except Exception as e:
        raise HTTPException(status_code=401, detail=str(e))

@router.post("/login-otp")
async def login_with_otp(otp_data: OTPVerify):
    """Login with OTP verification"""
    try:
        is_valid = await auth_service.verify_otp(otp_data.identifier, otp_data.otp_code)
        
        if not is_valid:
            raise HTTPException(status_code=400, detail="Invalid or expired OTP")
        
        # Login user
        result = await auth_service.login_user(otp_data.identifier, None, "mobile")
        return {
            "message": "Login successful",
            "user": result["user"],
            "token": result["token"]
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=401, detail=str(e))

@router.get("/me", response_model=Dict[str, Any])
async def get_current_user_info(current_user: dict = Depends(get_current_user)):
    """Get current user information"""
    return current_user


@router.post("/forgot-password")
async def forgot_password(email: str = Body(..., embed=True)):
    """Send password reset OTP to email"""
    try:
        # Generate OTP
        otp = auth_service.generate_otp()
        await auth_service.send_otp(email, otp, "password_reset")
        return {
            "message": "Password reset OTP sent to your email",
            "email": email
        }
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/reset-password")
async def reset_password(
    email: str = Body(...),
    otp_code: str = Body(...),
    new_password: str = Body(...)
):
    """Reset password with OTP verification"""
    try:
        # Verify OTP
        is_valid = await auth_service.verify_otp(email, otp_code)
        if not is_valid:
            raise HTTPException(status_code=400, detail="Invalid or expired OTP")
        
        # Update password
        from database.supabase_client import get_supabase_admin
        supabase = get_supabase_admin()
        
        # Find user
        user_result = supabase.table("users").select("*").eq("email", email).execute()
        if not user_result.data:
            raise HTTPException(status_code=404, detail="User not found")
        
        user = user_result.data[0]
        
        # Hash new password
        hashed_password = auth_service.hash_password(new_password)
        
        # Update password
        supabase.table("users").update({
            "password_hash": hashed_password
        }).eq("id", user["id"]).execute()
        
        return {"message": "Password reset successful"}
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))


@router.post("/request-otp")
async def request_otp(identifier: str = Body(..., embed=True), purpose: str = Body("login", embed=True)):
    """Request OTP for login or password reset"""
    try:
        otp = auth_service.generate_otp()
        await auth_service.send_otp(identifier, otp, purpose)
        return {
            "message": f"OTP sent to {identifier}",
            "identifier": identifier
        }
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))