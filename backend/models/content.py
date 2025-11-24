from pydantic import BaseModel
from typing import Optional, List, Dict, Any
from datetime import datetime
from enum import Enum

class ContentStatus(str, Enum):
    DRAFT = "draft"
    PUBLISHED = "published"
    ARCHIVED = "archived"
    PENDING_APPROVAL = "pending_approval"
    APPROVED = "approved"
    REJECTED = "rejected"

class ContentType(str, Enum):
    PAGE = "page"
    BLOG = "blog"
    NEWS = "news"
    EVENT = "event"
    PUBLICATION = "publication"
    ANNOUNCEMENT = "announcement"
    FORM = "form"

class ContentBase(BaseModel):
    title_en: str
    title_am: Optional[str] = None
    content_en: str
    content_am: Optional[str] = None
    content_type: ContentType
    status: ContentStatus = ContentStatus.DRAFT
    featured_image: Optional[str] = None
    slug: str
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    tags: List[str] = []

class ContentCreate(ContentBase):
    pass

class ContentUpdate(BaseModel):
    title_en: Optional[str] = None
    title_am: Optional[str] = None
    content_en: Optional[str] = None
    content_am: Optional[str] = None
    status: Optional[ContentStatus] = None
    featured_image: Optional[str] = None
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    tags: Optional[List[str]] = None

class ContentResponse(ContentBase):
    id: str
    author_id: str
    author_name: str
    created_at: datetime
    updated_at: Optional[datetime] = None
    published_at: Optional[datetime] = None
    views: int = 0

class PublicationBase(ContentBase):
    authors: List[str] = []
    publication_date: Optional[datetime] = None
    journal_name: Optional[str] = None
    doi: Optional[str] = None
    pdf_url: Optional[str] = None
    approval_status: ContentStatus = ContentStatus.PENDING_APPROVAL

class PublicationCreate(PublicationBase):
    pass

class PublicationApproval(BaseModel):
    publication_id: str
    status: ContentStatus  # approved or rejected
    reviewer_comments: Optional[str] = None