from typing import List, Dict, Any
from database.supabase_client import get_supabase_admin

class EventService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def get_all_events(self) -> List[Dict[str, Any]]:
        result = self.supabase.table("events").select("*, content(*)").execute()
        return result.data or []

event_service = EventService()
