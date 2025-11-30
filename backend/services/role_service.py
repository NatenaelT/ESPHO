from typing import List, Dict, Any, Optional
from models.role import Role, Permission, RolePermission, RoleCreate, RoleUpdate
from models.user import User

class RoleService:
    async def get_all_permissions(self) -> List[Dict[str, Any]]:
        """Get all available permissions grouped by category"""
        permissions = await Permission.find_all().sort("+permission_group").to_list()
        return [{"id": p.id, "name": p.name, "display_name": p.display_name, "group": p.permission_group} for p in permissions]
    
    async def get_all_roles(self) -> List[Dict[str, Any]]:
        """Get all roles with their permissions"""
        roles = await Role.find_all().to_list()
        result = []
        
        for role in roles:
            role_dict = {
                "id": role.id,
                "name": role.name,
                "display_name": role.display_name,
                "description": role.description,
                "is_system_role": role.is_system_role,
                "permissions": []
            }
            
            # Get permissions
            role_perms = await RolePermission.find(RolePermission.role_id == role.id).to_list()
            perm_ids = [rp.permission_id for rp in role_perms]
            
            if perm_ids:
                perms = await Permission.find(Permission.id.in_(perm_ids)).to_list()
                role_dict["permissions"] = [{"id": p.id, "name": p.name, "display_name": p.display_name} for p in perms]
            
            result.append(role_dict)
        
        return result
    
    async def get_role_by_id(self, role_id: str) -> Optional[Dict[str, Any]]:
        """Get role by ID with permissions"""
        role = await Role.find_one(Role.id == role_id)
        
        if not role:
            return None
        
        role_dict = {
            "id": role.id,
            "name": role.name,
            "display_name": role.display_name,
            "description": role.description,
            "is_system_role": role.is_system_role,
            "permissions": []
        }
        
        # Get permissions
        role_perms = await RolePermission.find(RolePermission.role_id == role_id).to_list()
        perm_ids = [rp.permission_id for rp in role_perms]
        
        if perm_ids:
            perms = await Permission.find(Permission.id.in_(perm_ids)).to_list()
            role_dict["permissions"] = [{"id": p.id, "name": p.name, "display_name": p.display_name} for p in perms]
        
        return role_dict
    
    async def create_role(self, role_data: RoleCreate) -> Dict[str, Any]:
        """Create new role with permissions"""
        role = Role(
            name=role_data.name,
            display_name=role_data.display_name,
            description=role_data.description,
            is_system_role=False
        )
        await role.insert()
        
        # Assign permissions
        if role_data.permission_ids:
            for perm_id in role_data.permission_ids:
                role_perm = RolePermission(
                    role_id=role.id,
                    permission_id=perm_id
                )
                await role_perm.insert()
        
        return await self.get_role_by_id(role.id)
    
    async def update_role(self, role_id: str, role_data: RoleUpdate) -> Dict[str, Any]:
        """Update role"""
        role = await Role.find_one(Role.id == role_id)
        
        if not role:
            raise Exception("Role not found")
        
        # Update role details (if not system role)
        if not role.is_system_role:
            if role_data.display_name:
                role.display_name = role_data.display_name
            if role_data.description is not None:
                role.description = role_data.description
            await role.save()
        
        # Update permissions
        if role_data.permission_ids is not None:
            await RolePermission.find(RolePermission.role_id == role_id).delete()
            
            for perm_id in role_data.permission_ids:
                role_perm = RolePermission(
                    role_id=role_id,
                    permission_id=perm_id
                )
                await role_perm.insert()
        
        return await self.get_role_by_id(role_id)
    
    async def delete_role(self, role_id: str) -> bool:
        """Delete role (cannot delete system roles)"""
        role = await Role.find_one(Role.id == role_id)
        
        if not role:
            return False
        
        if role.is_system_role:
            raise Exception("Cannot delete system roles")
        
        await role.delete()
        return True
    
    async def assign_role_to_user(self, user_id: str, role_id: str, assigned_by: str) -> bool:
        """Assign role to user"""
        user = await User.find_one(User.id == user_id)
        
        if not user:
            return False
        
        user.role_id = role_id
        await user.save()
        
        return True
    
    async def get_users_by_role(self, role_id: str) -> List[Dict[str, Any]]:
        """Get all users with specific role"""
        users = await User.find(User.role_id == role_id).to_list()
        return [{"id": u.id, "email": u.email, "full_name": u.full_name} for u in users]

role_service = RoleService()
