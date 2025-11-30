from typing import List, Dict, Any, Optional
from database.supabase_client import get_supabase_admin

class ContentService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def get_all_content(self, content_type: Optional[str] = None) -> List[Dict[str, Any]]:
        query = self.supabase.table("content").select("*")
        
        if content_type:
            query = query.eq("content_type", content_type)
        
        result = query.execute()
        return result.data or []

content_service = ContentService()
