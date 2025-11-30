from beanie import Document
from pydantic import BaseModel, Field
from typing import List, Optional
from datetime import datetime, timezone
from uuid import uuid4

class Permission(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    name: str
    display_name: str
    description: Optional[str] = None
    permission_group: str
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "permissions"
        indexes = ["name", "permission_group"]

class Role(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    name: str
    display_name: str
    description: Optional[str] = None
    is_system_role: bool = False
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "roles"
        indexes = ["name"]

class RolePermission(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    role_id: str
    permission_id: str
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "role_permissions"
        indexes = ["role_id", "permission_id"]

class UserPermissionOverride(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    permission_id: str
    is_granted: bool
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "user_permission_overrides"
        indexes = ["user_id", "permission_id"]

# Pydantic models for requests/responses
class PermissionBase(BaseModel):
    name: str
    display_name: str
    description: Optional[str] = None
    group: str

class PermissionCreate(PermissionBase):
    pass

class PermissionResponse(PermissionBase):
    id: str
    created_at: datetime

class RoleBase(BaseModel):
    name: str
    display_name: str
    description: Optional[str] = None
    is_system_role: bool = False

class RoleCreate(RoleBase):
    permission_ids: List[str] = []

class RoleUpdate(BaseModel):
    display_name: Optional[str] = None
    description: Optional[str] = None
    permission_ids: Optional[List[str]] = None

class RoleResponse(RoleBase):
    id: str
    permissions: List[PermissionResponse] = []
    created_at: datetime
    updated_at: Optional[datetime] = None

class RoleAssignment(BaseModel):
    user_id: str
    role_id: str
    assigned_by: str