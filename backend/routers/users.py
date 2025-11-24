from fastapi import APIRouter, HTTPException, Depends
from typing import List, Dict, Any
from database.supabase_client import get_supabase_admin
from middleware.auth_middleware import get_current_user, require_permissions

router = APIRouter(prefix="/api/users", tags=["Users"])

@router.get("/", response_model=List[Dict[str, Any]])
async def get_all_users(
    current_user: dict = Depends(require_permissions(["view_users"]))
):
    """Get all users"""
    supabase = get_supabase_admin()
    result = supabase.table("users").select(
        "id, email, mobile_number, full_name, auth_provider, preferred_language, is_active, role_id, created_at, last_login, roles(name, display_name)"
    ).execute()
    return result.data or []

@router.get("/{user_id}", response_model=Dict[str, Any])
async def get_user(
    user_id: str,
    current_user: dict = Depends(get_current_user)
):
    """Get user by ID"""
    # Users can view their own profile, admins can view any
    if current_user["id"] != user_id and "view_users" not in current_user.get("permissions", []):
        raise HTTPException(status_code=403, detail="Access denied")
    
    supabase = get_supabase_admin()
    result = supabase.table("users").select(
        "*, roles(name, display_name)"
    ).eq("id", user_id).execute()
    
    if not result.data:
        raise HTTPException(status_code=404, detail="User not found")
    
    return result.data[0]

@router.put("/{user_id}")
async def update_user(
    user_id: str,
    update_data: Dict[str, Any],
    current_user: dict = Depends(get_current_user)
):
    """Update user"""
    # Users can update their own profile, admins can update any
    if current_user["id"] != user_id and "edit_users" not in current_user.get("permissions", []):
        raise HTTPException(status_code=403, detail="Access denied")
    
    # Don't allow updating sensitive fields
    forbidden_fields = ["id", "password_hash", "role_id", "created_at"]
    for field in forbidden_fields:
        update_data.pop(field, None)
    
    supabase = get_supabase_admin()
    result = supabase.table("users").update(update_data).eq("id", user_id).execute()
    
    if not result.data:
        raise HTTPException(status_code=404, detail="User not found")
    
    return {"message": "User updated successfully", "user": result.data[0]}

@router.delete("/{user_id}")
async def delete_user(
    user_id: str,
    current_user: dict = Depends(require_permissions(["delete_users"]))
):
    """Delete user"""
    if current_user["id"] == user_id:
        raise HTTPException(status_code=400, detail="Cannot delete your own account")
    
    supabase = get_supabase_admin()
    result = supabase.table("users").delete().eq("id", user_id).execute()
    
    return {"message": "User deleted successfully"}

@router.get("/stats/summary")
async def get_user_stats(
    current_user: dict = Depends(require_permissions(["view_users"]))
):
    """Get user statistics"""
    supabase = get_supabase_admin()
    
    # Total users
    total = supabase.table("users").select("id", count="exact").execute()
    
    # Active users
    active = supabase.table("users").select("id", count="exact").eq("is_active", True).execute()
    
    # Users by role
    by_role = supabase.table("users").select("role_id, roles(name, display_name)", count="exact").execute()
    
    return {
        "total_users": total.count,
        "active_users": active.count,
        "by_role": by_role.data
    }