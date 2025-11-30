"""
Initialize database with default roles and permissions
"""
import asyncio
import sys
import os
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from database.mongodb import connect_to_mongo, close_mongo_connection
from models.role import Role, Permission, RolePermission

# Default Permissions
DEFAULT_PERMISSIONS = [
    # Content Management
    {"name": "content.view", "display_name": "View Content", "group": "content_management"},
    {"name": "content.create", "display_name": "Create Content", "group": "content_management"},
    {"name": "content.edit", "display_name": "Edit Content", "group": "content_management"},
    {"name": "content.delete", "display_name": "Delete Content", "group": "content_management"},
    {"name": "content.publish", "display_name": "Publish Content", "group": "content_management"},
    
    # User Management
    {"name": "user.view", "display_name": "View Users", "group": "user_management"},
    {"name": "user.create", "display_name": "Create Users", "group": "user_management"},
    {"name": "user.edit", "display_name": "Edit Users", "group": "user_management"},
    {"name": "user.delete", "display_name": "Delete Users", "group": "user_management"},
    
    # Role Management
    {"name": "role.view", "display_name": "View Roles", "group": "user_management"},
    {"name": "role.create", "display_name": "Create Roles", "group": "user_management"},
    {"name": "role.edit", "display_name": "Edit Roles", "group": "user_management"},
    {"name": "role.delete", "display_name": "Delete Roles", "group": "user_management"},
    {"name": "role.assign", "display_name": "Assign Roles", "group": "user_management"},
    
    # Publications
    {"name": "publication.view", "display_name": "View Publications", "group": "publications"},
    {"name": "publication.create", "display_name": "Create Publications", "group": "publications"},
    {"name": "publication.edit", "display_name": "Edit Publications", "group": "publications"},
    {"name": "publication.delete", "display_name": "Delete Publications", "group": "publications"},
    {"name": "publication.review", "display_name": "Review Publications", "group": "publications"},
    {"name": "publication.approve", "display_name": "Approve Publications", "group": "publications"},
    
    # Events
    {"name": "event.view", "display_name": "View Events", "group": "content_management"},
    {"name": "event.create", "display_name": "Create Events", "group": "content_management"},
    {"name": "event.edit", "display_name": "Edit Events", "group": "content_management"},
    {"name": "event.delete", "display_name": "Delete Events", "group": "content_management"},
    
    # Finance
    {"name": "donation.view", "display_name": "View Donations", "group": "finance"},
    {"name": "donation.manage", "display_name": "Manage Donations", "group": "finance"},
    {"name": "membership.view", "display_name": "View Memberships", "group": "finance"},
    {"name": "membership.manage", "display_name": "Manage Memberships", "group": "finance"},
    
    # System Settings
    {"name": "system.settings", "display_name": "System Settings", "group": "system_settings"},
    {"name": "system.logs", "display_name": "View System Logs", "group": "system_settings"},
    
    # Chat
    {"name": "chat.access", "display_name": "Access Chat", "group": "chat"},
    {"name": "chat.moderate", "display_name": "Moderate Chat", "group": "chat"},
]

# Default Roles with their permissions
DEFAULT_ROLES = [
    {
        "name": "visitor",
        "display_name": "Visitor",
        "description": "Public visitor with read-only access",
        "is_system_role": True,
        "permissions": ["content.view", "event.view", "publication.view"]
    },
    {
        "name": "member",
        "display_name": "Member",
        "description": "Registered member with basic access",
        "is_system_role": True,
        "permissions": [
            "content.view", "event.view", "publication.view",
            "publication.create", "chat.access"
        ]
    },
    {
        "name": "editor",
        "display_name": "Editor",
        "description": "Content editor with publishing rights",
        "is_system_role": True,
        "permissions": [
            "content.view", "content.create", "content.edit", "content.publish",
            "event.view", "event.create", "event.edit",
            "publication.view", "publication.create", "publication.edit", "publication.review",
            "chat.access"
        ]
    },
    {
        "name": "admin",
        "display_name": "Administrator",
        "description": "Full system access",
        "is_system_role": True,
        "permissions": [
            "content.view", "content.create", "content.edit", "content.delete", "content.publish",
            "user.view", "user.create", "user.edit", "user.delete",
            "role.view", "role.create", "role.edit", "role.delete", "role.assign",
            "publication.view", "publication.create", "publication.edit", "publication.delete", 
            "publication.review", "publication.approve",
            "event.view", "event.create", "event.edit", "event.delete",
            "donation.view", "donation.manage",
            "membership.view", "membership.manage",
            "system.settings", "system.logs",
            "chat.access", "chat.moderate"
        ]
    }
]

async def init_database():
    """Initialize database with roles and permissions"""
    print("🔄 Connecting to MongoDB...")
    await connect_to_mongo()
    
    # Create permissions
    print("
📋 Creating permissions...")
    permission_map = {}
    
    for perm_data in DEFAULT_PERMISSIONS:
        existing = await Permission.find_one(Permission.name == perm_data[\"name\"])
        if existing:
            print(f\"  ⏭️  Permission '{perm_data['name']}' already exists\")
            permission_map[perm_data[\"name\"]] = existing.id
        else:
            perm = Permission(
                name=perm_data[\"name\"],
                display_name=perm_data[\"display_name\"],
                permission_group=perm_data[\"group\"]
            )
            await perm.insert()
            permission_map[perm_data[\"name\"]] = perm.id
            print(f\"  ✅ Created permission: {perm_data['name']}\")
    
    # Create roles
    print(\"\
👥 Creating roles...\")
    for role_data in DEFAULT_ROLES:
        existing_role = await Role.find_one(Role.name == role_data[\"name\"])
        if existing_role:
            print(f\"  ⏭️  Role '{role_data['name']}' already exists\")
            role_id = existing_role.id
        else:
            role = Role(
                name=role_data[\"name\"],
                display_name=role_data[\"display_name\"],
                description=role_data[\"description\"],
                is_system_role=role_data[\"is_system_role\"]
            )
            await role.insert()
            role_id = role.id
            print(f\"  ✅ Created role: {role_data['name']}\")
        
        # Assign permissions to role
        print(f\"    🔗 Assigning permissions to {role_data['name']}...\")
        for perm_name in role_data[\"permissions\"]:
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
    
    print(\"\
✅ Database initialization complete!\")
    print(\"\
📊 Summary:\")
    total_perms = await Permission.count()
    total_roles = await Role.count()
    print(f\"  - Permissions: {total_perms}\")
    print(f\"  - Roles: {total_roles}\")
    print(\"\
💡 First user to register will automatically become an Admin.\
\")
    
    await close_mongo_connection()

if __name__ == \"__main__\":
    asyncio.run(init_database())
"}