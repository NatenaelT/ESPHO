from fastapi import APIRouter, HTTPException, Depends
from typing import List, Dict, Any
from models.role import RoleCreate, RoleUpdate, RoleResponse, PermissionResponse, RoleAssignment
from services.role_service import role_service
from middleware.auth_middleware import get_current_user, require_permissions

router = APIRouter(prefix="/api/roles", tags=["Roles & Permissions"])

@router.get("/permissions", response_model=List[Dict[str, Any]])
async def get_all_permissions(current_user: dict = Depends(get_current_user)):
    """Get all available permissions"""
    return await role_service.get_all_permissions()

@router.get("/", response_model=List[Dict[str, Any]])
async def get_all_roles(current_user: dict = Depends(get_current_user)):
    """Get all roles with permissions"""
    return await role_service.get_all_roles()

@router.get("/{role_id}", response_model=Dict[str, Any])
async def get_role(role_id: str, current_user: dict = Depends(get_current_user)):
    """Get role by ID"""
    role = await role_service.get_role_by_id(role_id)
    if not role:
        raise HTTPException(status_code=404, detail="Role not found")
    return role

@router.post("/", response_model=Dict[str, Any])
async def create_role(
    role_data: RoleCreate,
    current_user: dict = Depends(require_permissions(["manage_roles"]))
):
    """Create new role"""
    try:
        return await role_service.create_role(role_data)
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.put("/{role_id}", response_model=Dict[str, Any])
async def update_role(
    role_id: str,
    role_data: RoleUpdate,
    current_user: dict = Depends(require_permissions(["manage_roles"]))
):
    """Update role"""
    try:
        return await role_service.update_role(role_id, role_data)
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.delete("/{role_id}")
async def delete_role(
    role_id: str,
    current_user: dict = Depends(require_permissions(["manage_roles"]))
):
    """Delete role"""
    try:
        success = await role_service.delete_role(role_id)
        if not success:
            raise HTTPException(status_code=404, detail="Role not found")
        return {"message": "Role deleted successfully"}
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/assign")
async def assign_role(
    assignment: RoleAssignment,
    current_user: dict = Depends(require_permissions(["assign_roles"]))
):
    """Assign role to user"""
    try:
        success = await role_service.assign_role_to_user(
            assignment.user_id,
            assignment.role_id,
            current_user["id"]
        )
        if not success:
            raise HTTPException(status_code=400, detail="Failed to assign role")
        return {"message": "Role assigned successfully"}
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/{role_id}/users", response_model=List[Dict[str, Any]])
async def get_role_users(
    role_id: str,
    current_user: dict = Depends(require_permissions(["view_users"]))
):
    """Get all users with specific role"""
    return await role_service.get_users_by_role(role_id)

@router.get("/audit-logs/list", response_model=List[Dict[str, Any]])
async def get_audit_logs(
    limit: int = 100,
    current_user: dict = Depends(require_permissions(["view_audit_logs"]))
):
    """Get audit logs"""
    return await role_service.get_audit_logs(limit)