from typing import List, Dict, Any
from database.supabase_client import get_supabase_admin

class PublicationService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def get_all_publications(self) -> List[Dict[str, Any]]:
        result = self.supabase.table("publications").select("*").execute()
        return result.data or []

publication_service = PublicationService()
