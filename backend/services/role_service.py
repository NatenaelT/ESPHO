from typing import List, Dict, Any, Optional
from database.supabase_client import get_supabase_admin
from models.role import RoleCreate, RoleUpdate

class RoleService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def get_all_permissions(self) -> List[Dict[str, Any]]:
        result = self.supabase.table("permissions").select("*").order("permission_group").execute()
        return result.data or []
    
    async def get_all_roles(self) -> List[Dict[str, Any]]:
        roles_result = self.supabase.table("roles").select("*").execute()
        roles = roles_result.data or []
        
        for role in roles:
            perms_result = self.supabase.table("role_permissions").select(
                "permissions(*)"
            ).eq("role_id", role["id"]).execute()
            
            role["permissions"] = [p["permissions"] for p in perms_result.data if p.get("permissions")]
        
        return roles
    
    async def get_role_by_id(self, role_id: str) -> Optional[Dict[str, Any]]:
        role_result = self.supabase.table("roles").select("*").eq("id", role_id).execute()
        
        if not role_result.data:
            return None
        
        role = role_result.data[0]
        
        perms_result = self.supabase.table("role_permissions").select(
            "permissions(*)"
        ).eq("role_id", role_id).execute()
        
        role["permissions"] = [p["permissions"] for p in perms_result.data if p.get("permissions")]
        
        return role

    async def assign_role_to_user(self, user_id: str, role_id: str, assigned_by: str) -> bool:
        result = self.supabase.table("users").update({
            "role_id": role_id
        }).eq("id", user_id).execute()
        
        return bool(result.data)

role_service = RoleService()
