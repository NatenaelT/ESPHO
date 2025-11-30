from typing import Dict, Any
from database.supabase_client import get_supabase_admin

class UploadService:
    def __init__(self):
        self.supabase = get_supabase_admin()

upload_service = UploadService()
