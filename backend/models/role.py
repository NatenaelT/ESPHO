from pydantic import BaseModel
from typing import List, Optional
from datetime import datetime

class PermissionBase(BaseModel):
    name: str
    display_name: str
    description: Optional[str] = None
    group: str  # content_management, user_management, finance, system_settings, publications

class PermissionCreate(PermissionBase):
    pass

class PermissionResponse(PermissionBase):
    id: str
    created_at: datetime

class RoleBase(BaseModel):
    name: str
    display_name: str
    description: Optional[str] = None
    is_system_role: bool = False  # True for Visitor, Member, Editor, Admin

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