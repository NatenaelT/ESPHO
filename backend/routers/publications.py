from fastapi import APIRouter, HTTPException, Depends, Request
from typing import List, Dict, Any, Optional
from pydantic import BaseModel
from datetime import date, datetime
from services.publication_service import publication_service
from middleware.auth_middleware import get_current_user, require_permissions

router = APIRouter(prefix="/api/publications", tags=["Publications"])

class PublicationAuthor(BaseModel):
    name: str
    email: Optional[str] = None
    orcid: Optional[str] = None
    affiliation: Optional[str] = None
    is_corresponding: bool = False

class PublicationSubmit(BaseModel):
    title_en: str
    title_am: Optional[str] = None
    abstract_en: str
    abstract_am: Optional[str] = None
    authors: List[str]  # Array of author names
    author_details: Optional[List[PublicationAuthor]] = []
    publication_date: Optional[date] = None
    journal_name: Optional[str] = None
    volume: Optional[str] = None
    issue: Optional[str] = None
    pages: Optional[str] = None
    doi: Optional[str] = None
    pmid: Optional[str] = None
    isbn: Optional[str] = None
    publisher: Optional[str] = None
    publication_type: str = "journal_article"
    language: str = "English"
    keywords: List[str] = []
    pdf_url: Optional[str] = None

class PublicationReview(BaseModel):
    decision: str  # approved, rejected, revision_requested
    comments: Optional[str] = None

@router.post("/submit", response_model=Dict[str, Any])
async def submit_publication(
    publication_data: PublicationSubmit,
    current_user: dict = Depends(require_permissions(["submit_publication"]))
):
    """Submit publication for review"""
    try:
        result = await publication_service.submit_publication(
            publication_data.dict(),
            current_user["id"]
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/", response_model=Dict[str, Any])
async def list_publications(
    approval_status: Optional[str] = None,
    submitter_id: Optional[str] = None,
    limit: int = 20,
    offset: int = 0,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """List publications"""
    try:
        # Regular users can only see their own submissions or approved publications
        if current_user and "view_users" not in current_user.get("permissions", []):
            if not submitter_id:
                submitter_id = current_user["id"]
        
        result = await publication_service.list_publications(
            approval_status=approval_status,
            submitter_id=submitter_id,
            limit=limit,
            offset=offset
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/pending-review", response_model=Dict[str, Any])
async def get_pending_publications(
    limit: int = 50,
    offset: int = 0,
    current_user: dict = Depends(require_permissions(["review_publication"]))
):
    """Get publications pending review"""
    try:
        result = await publication_service.list_publications(
            approval_status="pending_approval",
            limit=limit,
            offset=offset
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/knowledge-hub", response_model=Dict[str, Any])
async def get_knowledge_hub(
    search: Optional[str] = None,
    limit: int = 50,
    offset: int = 0
):
    """Get approved publications for Knowledge Hub"""
    try:
        result = await publication_service.get_knowledge_hub(limit, offset, search)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/{publication_id}", response_model=Dict[str, Any])
async def get_publication(
    publication_id: str,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """Get publication by ID"""
    try:
        result = await publication_service.get_publication(publication_id)
        if not result:
            raise HTTPException(status_code=404, detail="Publication not found")
        
        # Increment views
        await publication_service.increment_views(publication_id)
        
        return result
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.put("/{publication_id}", response_model=Dict[str, Any])
async def update_publication(
    publication_id: str,
    publication_data: Dict[str, Any],
    current_user: dict = Depends(get_current_user)
):
    """Update publication"""
    try:
        # Check if user is the submitter or has permission
        pub = await publication_service.get_publication(publication_id)
        if not pub:
            raise HTTPException(status_code=404, detail="Publication not found")
        
        if pub["submitter_id"] != current_user["id"] and "manage_publications" not in current_user.get("permissions", []):
            raise HTTPException(status_code=403, detail="Access denied")
        
        result = await publication_service.update_publication(publication_id, publication_data)
        return result
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/{publication_id}/review", response_model=Dict[str, Any])
async def review_publication(
    publication_id: str,
    review_data: PublicationReview,
    current_user: dict = Depends(require_permissions(["review_publication"]))
):
    """Review publication (approve/reject/request revision)"""
    try:
        result = await publication_service.review_publication(
            publication_id,
            current_user["id"],
            review_data.decision,
            review_data.comments
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/{publication_id}/download")
async def track_download(
    publication_id: str,
    request: Request,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """Track publication download"""
    try:
        user_id = current_user["id"] if current_user else None
        ip_address = request.client.host if request.client else None
        
        await publication_service.track_download(publication_id, user_id, ip_address)
        
        return {"message": "Download tracked"}
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.delete("/{publication_id}")
async def delete_publication(
    publication_id: str,
    current_user: dict = Depends(require_permissions(["manage_publications"]))
):
    """Delete publication"""
    try:
        success = await publication_service.delete_publication(publication_id)
        if not success:
            raise HTTPException(status_code=404, detail="Publication not found")
        return {"message": "Publication deleted successfully"}
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))
