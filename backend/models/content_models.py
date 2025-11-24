from pydantic import BaseModel
from typing import Optional, List
from datetime import datetime

class CategoryBase(BaseModel):
    name_en: str
    name_am: Optional[str] = None
    slug: Optional[str] = None
    description_en: Optional[str] = None
    description_am: Optional[str] = None
    parent_id: Optional[str] = None
    icon: Optional[str] = None
    color: Optional[str] = None
    display_order: int = 0
    is_active: bool = True

class CategoryResponse(CategoryBase):
    id: str
    created_at: datetime

class CommentCreate(BaseModel):
    content_id: str
    comment_text: str
    parent_comment_id: Optional[str] = None

class CommentResponse(BaseModel):
    id: str
    content_id: str
    user_id: str
    parent_comment_id: Optional[str] = None
    comment_text: str
    is_approved: bool
    likes: int
    created_at: datetime
    updated_at: Optional[datetime] = None