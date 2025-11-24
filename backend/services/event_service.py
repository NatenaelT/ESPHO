from typing import List, Dict, Any, Optional
from datetime import datetime
from database.supabase_client import get_supabase_admin

class EventService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def create_event(self, event_data: Dict[str, Any], content_id: str) -> Dict[str, Any]:
        """Create event"""
        event_data["content_id"] = content_id
        
        result = self.supabase.table("events").insert(event_data).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to create event")
    
    async def get_event(self, event_id: str) -> Optional[Dict[str, Any]]:
        """Get event by ID"""
        result = self.supabase.table("events").select(
            "*, content(*)"
        ).eq("id", event_id).execute()
        
        if result.data:
            return result.data[0]
        return None
    
    async def list_events(
        self,
        event_type: Optional[str] = None,
        upcoming: bool = True,
        limit: int = 20,
        offset: int = 0
    ) -> Dict[str, Any]:
        """List events"""
        query = self.supabase.table("events").select(
            "*, content(*)",
            count="exact"
        )
        
        if event_type:
            query = query.eq("event_type", event_type)
        
        if upcoming:
            query = query.gte("event_date", datetime.utcnow().isoformat())
        
        result = query.order("event_date", desc=not upcoming).range(
            offset, offset + limit - 1
        ).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }
    
    async def update_event(self, event_id: str, event_data: Dict[str, Any]) -> Dict[str, Any]:
        """Update event"""
        result = self.supabase.table("events").update(event_data).eq("id", event_id).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to update event")
    
    async def delete_event(self, event_id: str) -> bool:
        """Delete event"""
        result = self.supabase.table("events").delete().eq("id", event_id).execute()
        return bool(result.data)
    
    # Event Registration
    async def register_for_event(
        self,
        event_id: str,
        registration_data: Dict[str, Any],
        user_id: Optional[str] = None
    ) -> Dict[str, Any]:
        """Register for event"""
        registration_data["event_id"] = event_id
        if user_id:
            registration_data["user_id"] = user_id
        
        result = self.supabase.table("event_registrations").insert(registration_data).execute()
        
        if result.data:
            # Increment current participants
            event = await self.get_event(event_id)
            current_participants = (event.get("current_participants") or 0) + 1
            await self.update_event(event_id, {"current_participants": current_participants})
            
            return result.data[0]
        raise Exception("Failed to register for event")
    
    async def get_event_registrations(
        self,
        event_id: str,
        limit: int = 100,
        offset: int = 0
    ) -> Dict[str, Any]:
        """Get event registrations"""
        result = self.supabase.table("event_registrations").select(
            "*",
            count="exact"
        ).eq("event_id", event_id).order(
            "created_at", desc=True
        ).range(offset, offset + limit - 1).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }
    
    async def update_registration_status(
        self,
        registration_id: str,
        status: str
    ) -> Dict[str, Any]:
        """Update registration status"""
        result = self.supabase.table("event_registrations").update({
            "attendance_status": status
        }).eq("id", registration_id).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to update registration status")

event_service = EventService()