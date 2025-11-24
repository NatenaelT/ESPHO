from fastapi import APIRouter, HTTPException, Depends, UploadFile, File, Form
from typing import List, Dict, Any, Optional
from pydantic import BaseModel
from services.content_service import content_service
from services.upload_service import upload_service
from middleware.auth_middleware import get_current_user, require_permissions
import json

router = APIRouter(prefix="/api/content", tags=["Content"])

class ContentCreate(BaseModel):
    title_en: str
    title_am: Optional[str] = None
    content_en: str
    content_am: Optional[str] = None
    excerpt_en: Optional[str] = None
    excerpt_am: Optional[str] = None
    content_type: str  # page, blog, news, event, announcement
    status: str = "draft"  # draft, published, archived
    slug: Optional[str] = None
    featured_image: Optional[str] = None
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    tags: List[str] = []
    is_featured: bool = False
    allow_comments: bool = True

class ContentUpdate(BaseModel):
    title_en: Optional[str] = None
    title_am: Optional[str] = None
    content_en: Optional[str] = None
    content_am: Optional[str] = None
    excerpt_en: Optional[str] = None
    excerpt_am: Optional[str] = None
    status: Optional[str] = None
    featured_image: Optional[str] = None
    meta_description_en: Optional[str] = None
    meta_description_am: Optional[str] = None
    tags: Optional[List[str]] = None
    is_featured: Optional[bool] = None
    allow_comments: Optional[bool] = None

@router.post("/", response_model=Dict[str, Any])
async def create_content(
    content_data: ContentCreate,
    current_user: dict = Depends(require_permissions(["create_blog"]))
):
    """Create new content"""
    try:
        result = await content_service.create_content(
            content_data.dict(exclude_unset=True),
            current_user["id"]
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/", response_model=Dict[str, Any])
async def list_content(
    content_type: Optional[str] = None,
    status: Optional[str] = None,
    author_id: Optional[str] = None,
    limit: int = 20,
    offset: int = 0,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """List content with filters"""
    try:
        result = await content_service.list_content(
            content_type=content_type,
            status=status,
            author_id=author_id,
            limit=limit,
            offset=offset
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/{content_id}", response_model=Dict[str, Any])
async def get_content(
    content_id: str,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """Get content by ID"""
    try:
        result = await content_service.get_content(content_id)
        if not result:
            raise HTTPException(status_code=404, detail="Content not found")
        
        # Increment views
        await content_service.increment_views(content_id)
        
        return result
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/slug/{slug}", response_model=Dict[str, Any])
async def get_content_by_slug(
    slug: str,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """Get content by slug"""
    try:
        result = await content_service.get_content_by_slug(slug)
        if not result:
            raise HTTPException(status_code=404, detail="Content not found")
        
        # Increment views
        await content_service.increment_views(result["id"])
        
        return result
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.put("/{content_id}", response_model=Dict[str, Any])
async def update_content(
    content_id: str,
    content_data: ContentUpdate,
    current_user: dict = Depends(require_permissions(["edit_blog"]))
):
    """Update content"""
    try:
        result = await content_service.update_content(
            content_id,
            content_data.dict(exclude_unset=True),
            current_user["id"]
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.delete("/{content_id}")
async def delete_content(
    content_id: str,
    current_user: dict = Depends(require_permissions(["delete_blog"]))
):
    """Delete content"""
    try:
        success = await content_service.delete_content(content_id)
        if not success:
            raise HTTPException(status_code=404, detail="Content not found")
        return {"message": "Content deleted successfully"}
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/{content_id}/like")
async def toggle_like(
    content_id: str,
    current_user: dict = Depends(get_current_user)
):
    """Toggle like on content"""
    try:
        result = await content_service.toggle_like(content_id, current_user["id"])
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

# Category endpoints
@router.post("/categories/", response_model=Dict[str, Any])
async def create_category(
    name_en: str = Form(...),
    name_am: Optional[str] = Form(None),
    description_en: Optional[str] = Form(None),
    description_am: Optional[str] = Form(None),
    parent_id: Optional[str] = Form(None),
    current_user: dict = Depends(require_permissions(["manage_categories"]))
):
    """Create category"""
    try:
        category_data = {
            "name_en": name_en,
            "name_am": name_am,
            "description_en": description_en,
            "description_am": description_am,
            "parent_id": parent_id
        }
        result = await content_service.create_category(category_data)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/categories/", response_model=List[Dict[str, Any]])
async def list_categories(
    parent_id: Optional[str] = None
):
    """List categories"""
    try:
        result = await content_service.list_categories(parent_id)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

# Upload endpoint
@router.post("/upload")
async def upload_file(
    file: UploadFile = File(...),
    folder: str = Form("content"),
    current_user: dict = Depends(get_current_user)
):
    """Upload file"""
    try:
        result = await upload_service.upload_file(file, folder, current_user["id"])
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/media/library")
async def get_media_library(
    folder: Optional[str] = None,
    limit: int = 50,
    offset: int = 0,
    current_user: dict = Depends(get_current_user)
):
    """Get media library"""
    try:
        result = await upload_service.get_media_library(folder, limit, offset)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))