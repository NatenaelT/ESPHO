from beanie import Document
from pydantic import BaseModel, Field
from typing import List, Optional, Dict, Any
from datetime import datetime, timezone
from uuid import uuid4

# ============================================================================
# CONTENT MODELS
# ============================================================================

class Content(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    content_en: str
    content_am: Optional[str] = None
    excerpt_en: Optional[str] = None
    excerpt_am: Optional[str] = None
    content_type: str
    status: str = "draft"
    slug: str
    featured_image: Optional[str] = None
    gallery: Optional[List[str]] = []
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    meta_keywords: Optional[List[str]] = []
    tags: Optional[List[str]] = []
    author_id: Optional[str] = None
    editor_id: Optional[str] = None
    views: int = 0
    likes: int = 0
    is_featured: bool = False
    allow_comments: bool = True
    seo_score: int = 0
    reading_time: Optional[int] = None
    published_at: Optional[datetime] = None
    scheduled_at: Optional[datetime] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "content"
        indexes = ["slug", "content_type", "status", "author_id"]

class ContentVersion(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    content_id: str
    version_number: int
    title_en: Optional[str] = None
    title_am: Optional[str] = None
    content_en: Optional[str] = None
    content_am: Optional[str] = None
    changed_by: Optional[str] = None
    change_summary: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "content_versions"
        indexes = ["content_id"]

class ContentComment(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    content_id: str
    user_id: str
    parent_comment_id: Optional[str] = None
    comment_text: str
    is_approved: bool = False
    is_flagged: bool = False
    likes: int = 0
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "content_comments"
        indexes = ["content_id", "user_id"]

class ContentLike(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    content_id: str
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "content_likes"
        indexes = ["user_id", "content_id"]

class Category(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    name_en: str
    name_am: Optional[str] = None
    slug: str
    description_en: Optional[str] = None
    description_am: Optional[str] = None
    parent_id: Optional[str] = None
    icon: Optional[str] = None
    order_index: int = 0
    is_active: bool = True
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "categories"
        indexes = ["slug", "parent_id"]

class CategoryContent(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    category_id: str
    content_id: str
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "category_content"
        indexes = ["category_id", "content_id"]

# ============================================================================
# EVENTS
# ============================================================================

class Event(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    content_id: str
    event_type: str
    event_mode: str = "in-person"
    start_date: datetime
    end_date: datetime
    timezone: str = "Africa/Addis_Ababa"
    location_name: Optional[str] = None
    location_address: Optional[str] = None
    location_coordinates: Optional[Dict[str, float]] = None
    virtual_link: Optional[str] = None
    max_attendees: Optional[int] = None
    registration_deadline: Optional[datetime] = None
    registration_fee: Optional[float] = None
    organizer_id: Optional[str] = None
    contact_email: Optional[str] = None
    contact_phone: Optional[str] = None
    status: str = "upcoming"
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "events"
        indexes = ["content_id", "start_date", "status"]

# ============================================================================
# PUBLICATIONS
# ============================================================================

class Publication(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    abstract_en: str
    abstract_am: Optional[str] = None
    publication_type: str
    authors: List[str] = []
    author_affiliations: Optional[List[str]] = []
    keywords: Optional[List[str]] = []
    publication_date: Optional[datetime] = None
    journal_name: Optional[str] = None
    volume: Optional[str] = None
    issue: Optional[str] = None
    pages: Optional[str] = None
    doi: Optional[str] = None
    pmid: Optional[str] = None
    submission_status: str = "draft"
    submitted_by: Optional[str] = None
    reviewed_by: Optional[str] = None
    approval_status: str = "pending"
    views: int = 0
    downloads: int = 0
    citation_count: int = 0
    tags: Optional[List[str]] = []
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    published_at: Optional[datetime] = None
    
    class Settings:
        name = "publications"
        indexes = ["publication_type", "submission_status", "submitted_by"]

class PublicationFile(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    publication_id: str
    file_type: str
    file_name: str
    file_url: str
    file_size: Optional[int] = None
    mime_type: Optional[str] = None
    uploaded_by: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "publication_files"
        indexes = ["publication_id"]

class PublicationReview(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    publication_id: str
    reviewer_id: str
    status: str = "pending"
    comments: Optional[str] = None
    rating: Optional[int] = None
    reviewed_at: Optional[datetime] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "publication_reviews"
        indexes = ["publication_id", "reviewer_id"]

# ============================================================================
# ANNOUNCEMENTS
# ============================================================================

class Announcement(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    message_en: str
    message_am: Optional[str] = None
    announcement_type: str = "general"
    priority: str = "normal"
    target_audience: Optional[List[str]] = []
    is_active: bool = True
    start_date: Optional[datetime] = None
    end_date: Optional[datetime] = None
    created_by: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "announcements"
        indexes = ["announcement_type", "is_active", "created_by"]

# ============================================================================
# FORMS
# ============================================================================

class Form(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    description_en: Optional[str] = None
    description_am: Optional[str] = None
    form_type: str = "general"
    is_active: bool = True
    requires_authentication: bool = True
    allow_multiple_submissions: bool = False
    submission_deadline: Optional[datetime] = None
    notification_email: Optional[str] = None
    created_by: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "forms"
        indexes = ["form_type", "is_active"]

class FormField(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    form_id: str
    field_name: str
    field_label_en: str
    field_label_am: Optional[str] = None
    field_type: str
    is_required: bool = False
    placeholder_en: Optional[str] = None
    placeholder_am: Optional[str] = None
    options: Optional[List[str]] = []
    validation_rules: Optional[Dict[str, Any]] = {}
    order_index: int = 0
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "form_fields"
        indexes = ["form_id"]

class FormSubmission(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    form_id: str
    user_id: Optional[str] = None
    submission_data: Dict[str, Any] = {}
    status: str = "submitted"
    ip_address: Optional[str] = None
    user_agent: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "form_submissions"
        indexes = ["form_id", "user_id"]

# ============================================================================
# MEMBER PROFILES
# ============================================================================

class MemberProfile(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    member_id: Optional[str] = None
    professional_info: Optional[Dict[str, Any]] = {}
    education: Optional[List[Dict[str, Any]]] = []
    experience: Optional[List[Dict[str, Any]]] = []
    research_interests: Optional[List[str]] = []
    publications_list: Optional[List[str]] = []
    awards: Optional[List[Dict[str, Any]]] = []
    social_links: Optional[Dict[str, str]] = {}
    visibility: str = "public"
    is_verified: bool = False
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "member_profiles"
        indexes = ["user_id", "member_id"]

# ============================================================================
# DONATIONS & MEMBERSHIPS
# ============================================================================

class Donation(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    donor_name: str
    donor_email: Optional[str] = None
    donor_phone: Optional[str] = None
    amount: float
    currency: str = "ETB"
    donation_type: str = "one-time"
    payment_method: str
    payment_status: str = "pending"
    transaction_id: Optional[str] = None
    message: Optional[str] = None
    is_anonymous: bool = False
    user_id: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "donations"
        indexes = ["user_id", "payment_status"]

class MembershipPlan(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    name_en: str
    name_am: Optional[str] = None
    description_en: str
    description_am: Optional[str] = None
    plan_type: str
    price: float
    currency: str = "ETB"
    duration_months: int
    features: List[str] = []
    is_active: bool = True
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "membership_plans"
        indexes = ["plan_type", "is_active"]

class UserMembership(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: str
    plan_id: str
    payment_status: str = "pending"
    transaction_id: Optional[str] = None
    start_date: Optional[datetime] = None
    end_date: Optional[datetime] = None
    is_active: bool = False
    auto_renew: bool = False
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "user_memberships"
        indexes = ["user_id", "plan_id"]

# ============================================================================
# KNOWLEDGE HUB
# ============================================================================

class KnowledgeResource(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    description_en: str
    description_am: Optional[str] = None
    resource_type: str
    file_url: Optional[str] = None
    external_link: Optional[str] = None
    thumbnail: Optional[str] = None
    tags: Optional[List[str]] = []
    category_id: Optional[str] = None
    uploaded_by: Optional[str] = None
    views: int = 0
    downloads: int = 0
    is_featured: bool = False
    is_active: bool = True
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "knowledge_resources"
        indexes = ["resource_type", "category_id", "uploaded_by"]

# ============================================================================
# ACTIVITY LOG
# ============================================================================

class ActivityLog(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    user_id: Optional[str] = None
    action_type: str
    entity_type: str
    entity_id: Optional[str] = None
    description: str
    ip_address: Optional[str] = None
    user_agent: Optional[str] = None
    metadata: Optional[Dict[str, Any]] = {}
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "activity_logs"
        indexes = ["user_id", "action_type", "entity_type"]

# ============================================================================
# PAGES
# ============================================================================

class Page(Document):
    id: str = Field(default_factory=lambda: str(uuid4()))
    title_en: str
    title_am: Optional[str] = None
    slug: str
    content_en: str
    content_am: Optional[str] = None
    template: str = "default"
    is_published: bool = False
    meta_title_en: Optional[str] = None
    meta_title_am: Optional[str] = None
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    created_by: Optional[str] = None
    created_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    updated_at: datetime = Field(default_factory=lambda: datetime.now(timezone.utc))
    
    class Settings:
        name = "pages"
        indexes = ["slug", "is_published"]
