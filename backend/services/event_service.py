from typing import List, Dict, Any, Optional
from models.content_models import Event

class EventService:
    async def get_all_events(self, status: Optional[str] = None) -> List[Dict[str, Any]]:
        """Get all events"""
        if status:
            events = await Event.find(Event.status == status).to_list()
        else:
            events = await Event.find_all().to_list()
        
        return [self._event_to_dict(e) for e in events]
    
    async def get_event_by_id(self, event_id: str) -> Optional[Dict[str, Any]]:
        """Get event by ID"""
        event = await Event.find_one(Event.id == event_id)
        return self._event_to_dict(event) if event else None
    
    def _event_to_dict(self, event: Event) -> Dict[str, Any]:
        return {
            "id": event.id,
            "content_id": event.content_id,
            "event_type": event.event_type,
            "start_date": event.start_date,
            "end_date": event.end_date,
            "location_name": event.location_name,
            "status": event.status
        }

event_service = EventService()
