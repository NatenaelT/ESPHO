from fastapi import APIRouter, HTTPException, Depends
from typing import List, Dict, Any
from database.supabase_client import get_supabase_admin
from middleware.auth_middleware import get_current_user

router = APIRouter(prefix="/api/users", tags=["Users"])

@router.get("/", response_model=List[Dict[str, Any]])
async def get_all_users(
    current_user: dict = Depends(get_current_user)
):
    supabase = get_supabase_admin()
    result = supabase.table("users").select(
        "id, email, full_name, is_active, role_id, created_at"
    ).execute()
    return result.data or []

@router.get("/{user_id}", response_model=Dict[str, Any]])
async def get_user(
    user_id: str,
    current_user: dict = Depends(get_current_user)
):
    if current_user["id"] != user_id:
        raise HTTPException(status_code=403, detail="Access denied")
    
    supabase = get_supabase_admin()
    result = supabase.table("users").select("*").eq("id", user_id).execute()
    
    if not result.data:
        raise HTTPException(status_code=404, detail="User not found")
    
    return result.data[0]
