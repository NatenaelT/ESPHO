from fastapi import APIRouter, HTTPException, Depends
from typing import List, Dict, Any
from models.user import User
from middleware.auth_middleware import get_current_user

router = APIRouter(prefix="/api/users", tags=["Users"])

@router.get("/", response_model=List[Dict[str, Any]])
async def get_all_users(
    current_user: dict = Depends(get_current_user)
):
    """Get all users"""
    users = await User.find_all().to_list()
    return [{
        "id": u.id,
        "email": u.email,
        "full_name": u.full_name,
        "is_active": u.is_active,
        "created_at": u.created_at
    } for u in users]

@router.get("/{user_id}", response_model=Dict[str, Any])
async def get_user(
    user_id: str,
    current_user: dict = Depends(get_current_user)
):
    """Get user by ID"""
    if current_user["id"] != user_id:
        raise HTTPException(status_code=403, detail="Access denied")
    
    user = await User.find_one(User.id == user_id)
    if not user:
        raise HTTPException(status_code=404, detail="User not found")
    
    return {
        "id": user.id,
        "email": user.email,
        "full_name": user.full_name,
        "is_active": user.is_active,
        "role_id": user.role_id
    }
