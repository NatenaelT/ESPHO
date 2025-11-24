from fastapi import APIRouter, HTTPException, Depends
from typing import List, Dict, Any, Optional
from pydantic import BaseModel
from datetime import datetime
from services.event_service import event_service
from services.content_service import content_service
from middleware.auth_middleware import get_current_user, require_permissions

router = APIRouter(prefix="/api/events", tags=["Events"])

class EventCreate(BaseModel):
    # Content fields
    title_en: str
    title_am: Optional[str] = None
    content_en: str
    content_am: Optional[str] = None
    excerpt_en: Optional[str] = None
    excerpt_am: Optional[str] = None
    featured_image: Optional[str] = None
    tags: List[str] = []
    
    # Event specific fields
    event_date: datetime
    event_end_date: Optional[datetime] = None
    location_en: str
    location_am: Optional[str] = None
    venue_en: Optional[str] = None
    venue_am: Optional[str] = None
    event_type: str  # conference, workshop, webinar, meeting, seminar
    event_mode: str = "in-person"  # in-person, virtual, hybrid
    meeting_link: Optional[str] = None
    registration_link: Optional[str] = None
    registration_deadline: Optional[datetime] = None
    max_participants: Optional[int] = None
    is_free: bool = True
    price: Optional[float] = None
    currency: str = "ETB"
    organizer_name: Optional[str] = None
    organizer_email: Optional[str] = None
    organizer_phone: Optional[str] = None

class EventRegistration(BaseModel):
    full_name: str
    email: str
    phone: Optional[str] = None
    organization: Optional[str] = None
    position: Optional[str] = None
    dietary_requirements: Optional[str] = None
    special_needs: Optional[str] = None

@router.post("/", response_model=Dict[str, Any])
async def create_event(
    event_data: EventCreate,
    current_user: dict = Depends(require_permissions(["create_event"]))
):
    """Create new event"""
    try:
        # Create content first
        content_dict = {
            "title_en": event_data.title_en,
            "title_am": event_data.title_am,
            "content_en": event_data.content_en,
            "content_am": event_data.content_am,
            "excerpt_en": event_data.excerpt_en,
            "excerpt_am": event_data.excerpt_am,
            "content_type": "event",
            "status": "published",
            "featured_image": event_data.featured_image,
            "tags": event_data.tags
        }
        
        content = await content_service.create_content(content_dict, current_user["id"])
        
        # Create event
        event_dict = {
            "event_date": event_data.event_date.isoformat(),
            "event_end_date": event_data.event_end_date.isoformat() if event_data.event_end_date else None,
            "location_en": event_data.location_en,
            "location_am": event_data.location_am,
            "venue_en": event_data.venue_en,
            "venue_am": event_data.venue_am,
            "event_type": event_data.event_type,
            "event_mode": event_data.event_mode,
            "meeting_link": event_data.meeting_link,
            "registration_link": event_data.registration_link,
            "registration_deadline": event_data.registration_deadline.isoformat() if event_data.registration_deadline else None,
            "max_participants": event_data.max_participants,
            "is_free": event_data.is_free,
            "price": event_data.price,
            "currency": event_data.currency,
            "organizer_name": event_data.organizer_name,
            "organizer_email": event_data.organizer_email,
            "organizer_phone": event_data.organizer_phone
        }
        
        event = await event_service.create_event(event_dict, content["id"])
        
        return {**content, **event}
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/", response_model=Dict[str, Any])
async def list_events(
    event_type: Optional[str] = None,
    upcoming: bool = True,
    limit: int = 20,
    offset: int = 0
):
    """List events"""
    try:
        result = await event_service.list_events(event_type, upcoming, limit, offset)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/{event_id}", response_model=Dict[str, Any])
async def get_event(event_id: str):
    """Get event by ID"""
    try:
        result = await event_service.get_event(event_id)
        if not result:
            raise HTTPException(status_code=404, detail="Event not found")
        return result
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.post("/{event_id}/register", response_model=Dict[str, Any])
async def register_for_event(
    event_id: str,
    registration_data: EventRegistration,
    current_user: Optional[dict] = Depends(get_current_user)
):
    """Register for event"""
    try:
        user_id = current_user["id"] if current_user else None
        result = await event_service.register_for_event(
            event_id,
            registration_data.dict(),
            user_id
        )
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.get("/{event_id}/registrations", response_model=Dict[str, Any])
async def get_event_registrations(
    event_id: str,
    limit: int = 100,
    offset: int = 0,
    current_user: dict = Depends(require_permissions(["view_users"]))
):
    """Get event registrations"""
    try:
        result = await event_service.get_event_registrations(event_id, limit, offset)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

@router.put("/registrations/{registration_id}/status")
async def update_registration_status(
    registration_id: str,
    status: str,
    current_user: dict = Depends(require_permissions(["edit_event"]))
):
    """Update registration status"""
    try:
        result = await event_service.update_registration_status(registration_id, status)
        return result
    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))