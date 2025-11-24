from typing import List, Dict, Any, Optional
from database.supabase_client import get_supabase_admin
from models.role import RoleCreate, RoleUpdate

class RoleService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def get_all_permissions(self) -> List[Dict[str, Any]]:
        """Get all available permissions grouped by category"""
        result = self.supabase.table("permissions").select("*").order("permission_group").execute()
        return result.data or []
    
    async def get_all_roles(self) -> List[Dict[str, Any]]:
        """Get all roles with their permissions"""
        roles_result = self.supabase.table("roles").select("*").execute()
        roles = roles_result.data or []
        
        # Get permissions for each role
        for role in roles:
            perms_result = self.supabase.table("role_permissions").select(
                "permissions(*)"
            ).eq("role_id", role["id"]).execute()
            
            role["permissions"] = [p["permissions"] for p in perms_result.data if p.get("permissions")]
        
        return roles
    
    async def get_role_by_id(self, role_id: str) -> Optional[Dict[str, Any]]:
        """Get role by ID with permissions"""
        role_result = self.supabase.table("roles").select("*").eq("id", role_id).execute()
        
        if not role_result.data:
            return None
        
        role = role_result.data[0]
        
        # Get permissions
        perms_result = self.supabase.table("role_permissions").select(
            "permissions(*)"
        ).eq("role_id", role_id).execute()
        
        role["permissions"] = [p["permissions"] for p in perms_result.data if p.get("permissions")]
        
        return role
    
    async def create_role(self, role_data: RoleCreate) -> Dict[str, Any]:
        """Create new role with permissions"""
        # Create role
        role_dict = {
            "name": role_data.name,
            "display_name": role_data.display_name,
            "description": role_data.description,
            "is_system_role": False
        }
        
        result = self.supabase.table("roles").insert(role_dict).execute()
        
        if not result.data:
            raise Exception("Failed to create role")
        
        role = result.data[0]
        
        # Assign permissions
        if role_data.permission_ids:
            permission_assignments = [
                {"role_id": role["id"], "permission_id": perm_id}
                for perm_id in role_data.permission_ids
            ]
            self.supabase.table("role_permissions").insert(permission_assignments).execute()
        
        return await self.get_role_by_id(role["id"])
    
    async def update_role(self, role_id: str, role_data: RoleUpdate) -> Dict[str, Any]:
        """Update role"""
        # Check if system role
        role = await self.get_role_by_id(role_id)
        if role and role.get("is_system_role"):
            # Can only update permissions for system roles
            if role_data.permission_ids is not None:
                # Delete existing permissions
                self.supabase.table("role_permissions").delete().eq("role_id", role_id).execute()
                
                # Add new permissions
                if role_data.permission_ids:
                    permission_assignments = [
                        {"role_id": role_id, "permission_id": perm_id}
                        for perm_id in role_data.permission_ids
                    ]
                    self.supabase.table("role_permissions").insert(permission_assignments).execute()
        else:
            # Update role details
            update_dict = {}
            if role_data.display_name:
                update_dict["display_name"] = role_data.display_name
            if role_data.description is not None:
                update_dict["description"] = role_data.description
            
            if update_dict:
                self.supabase.table("roles").update(update_dict).eq("id", role_id).execute()
            
            # Update permissions
            if role_data.permission_ids is not None:
                self.supabase.table("role_permissions").delete().eq("role_id", role_id).execute()
                
                if role_data.permission_ids:
                    permission_assignments = [
                        {"role_id": role_id, "permission_id": perm_id}
                        for perm_id in role_data.permission_ids
                    ]
                    self.supabase.table("role_permissions").insert(permission_assignments).execute()
        
        return await self.get_role_by_id(role_id)
    
    async def delete_role(self, role_id: str) -> bool:
        """Delete role (cannot delete system roles)"""
        role = await self.get_role_by_id(role_id)
        
        if not role:
            return False
        
        if role.get("is_system_role"):
            raise Exception("Cannot delete system roles")
        
        self.supabase.table("roles").delete().eq("id", role_id).execute()
        return True
    
    async def assign_role_to_user(self, user_id: str, role_id: str, assigned_by: str) -> bool:
        """Assign role to user"""
        result = self.supabase.table("users").update({
            "role_id": role_id
        }).eq("id", user_id).execute()
        
        # Log the action
        self.supabase.table("audit_logs").insert({
            "user_id": assigned_by,
            "action": "assign_role",
            "resource_type": "user",
            "resource_id": user_id,
            "details": {"role_id": role_id}
        }).execute()
        
        return bool(result.data)
    
    async def get_users_by_role(self, role_id: str) -> List[Dict[str, Any]]:
        """Get all users with specific role"""
        result = self.supabase.table("users").select("*").eq("role_id", role_id).execute()
        return result.data or []
    
    async def get_audit_logs(self, limit: int = 100) -> List[Dict[str, Any]]:
        """Get audit logs"""
        result = self.supabase.table("audit_logs").select(
            "*, users(full_name, email)"
        ).order("created_at", desc=True).limit(limit).execute()
        return result.data or []

role_service = RoleService()