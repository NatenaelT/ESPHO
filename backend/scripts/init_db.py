import asyncio
import sys
import os
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from database.mongodb import connect_to_mongo, close_mongo_connection
from models.role import Role, Permission, RolePermission

DEFAULT_PERMISSIONS = [
    {"name": "content.view", "display_name": "View Content", "group": "content_management"},
    {"name": "content.create", "display_name": "Create Content", "group": "content_management"},
    {"name": "content.edit", "display_name": "Edit Content", "group": "content_management"},
    {"name": "content.delete", "display_name": "Delete Content", "group": "content_management"},
    {"name": "user.view", "display_name": "View Users", "group": "user_management"},
    {"name": "role.view", "display_name": "View Roles", "group": "user_management"},
]

DEFAULT_ROLES = [
    {
        "name": "visitor",
        "display_name": "Visitor",
        "description": "Public visitor",
        "is_system_role": True,
        "permissions": ["content.view"]
    },
    {
        "name": "member",
        "display_name": "Member",
        "description": "Registered member",
        "is_system_role": True,
        "permissions": ["content.view", "content.create"]
    },
    {
        "name": "editor",
        "display_name": "Editor",
        "description": "Content editor",
        "is_system_role": True,
        "permissions": ["content.view", "content.create", "content.edit"]
    },
    {
        "name": "admin",
        "display_name": "Administrator",
        "description": "Full access",
        "is_system_role": True,
        "permissions": ["content.view", "content.create", "content.edit", "content.delete", "user.view", "role.view"]
    }
]

async def init_database():
    print("Connecting to MongoDB...")
    await connect_to_mongo()
    
    permission_map = {}
    
    for perm_data in DEFAULT_PERMISSIONS:
        existing = await Permission.find_one(Permission.name == perm_data["name"])
        if existing:
            permission_map[perm_data["name"]] = existing.id
        else:
            perm = Permission(
                name=perm_data["name"],
                display_name=perm_data["display_name"],
                permission_group=perm_data["group"]
            )
            await perm.insert()
            permission_map[perm_data["name"]] = perm.id
            print(f"Created permission: {perm_data['name']}")
    
    for role_data in DEFAULT_ROLES:
        existing_role = await Role.find_one(Role.name == role_data["name"])
        if existing_role:
            role_id = existing_role.id
        else:
            role = Role(
                name=role_data["name"],
                display_name=role_data["display_name"],
                description=role_data["description"],
                is_system_role=role_data["is_system_role"]
            )
            await role.insert()
            role_id = role.id
            print(f"Created role: {role_data['name']}")
        
        for perm_name in role_data["permissions"]:
            if perm_name in permission_map:
                perm_id = permission_map[perm_name]
                existing_link = await RolePermission.find_one(
                    RolePermission.role_id == role_id,
                    RolePermission.permission_id == perm_id
                )
                if not existing_link:
                    role_perm = RolePermission(
                        role_id=role_id,
                        permission_id=perm_id
                    )
                    await role_perm.insert()
    
    print("Database initialized!")
    await close_mongo_connection()

if __name__ == "__main__":
    asyncio.run(init_database())
