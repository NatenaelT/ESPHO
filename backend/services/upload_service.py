from typing import Dict, Any, Optional
import os
import uuid
from datetime import datetime
from database.supabase_client import get_supabase_admin
from fastapi import UploadFile
import mimetypes

class UploadService:
    def __init__(self):
        self.supabase = get_supabase_admin()
        self.storage_bucket = "media"  # Default bucket
    
    async def upload_file(
        self,
        file: UploadFile,
        folder: str = "general",
        user_id: Optional[str] = None
    ) -> Dict[str, Any]:
        """Upload file to Supabase storage"""
        try:
            # Generate unique filename
            file_ext = os.path.splitext(file.filename)[1]
            unique_filename = f"{uuid.uuid4()}{file_ext}"
            file_path = f"{folder}/{unique_filename}"
            
            # Read file content
            content = await file.read()
            
            # Upload to Supabase storage
            result = self.supabase.storage.from_(self.storage_bucket).upload(
                file_path,
                content,
                {"content-type": file.content_type}
            )
            
            # Get public URL
            public_url = self.supabase.storage.from_(self.storage_bucket).get_public_url(file_path)
            
            # Save to media library
            media_data = {
                "file_name": unique_filename,
                "original_name": file.filename,
                "file_type": file.content_type,
                "file_size": len(content),
                "mime_type": file.content_type,
                "file_url": public_url,
                "folder": folder,
                "uploaded_by": user_id,
                "is_public": True
            }
            
            media_result = self.supabase.table("media_library").insert(media_data).execute()
            
            if media_result.data:
                return media_result.data[0]
            
            return {
                "file_url": public_url,
                "file_name": unique_filename,
                "original_name": file.filename
            }
        
        except Exception as e:
            raise Exception(f"Upload failed: {str(e)}")
    
    async def delete_file(self, file_path: str) -> bool:
        """Delete file from storage"""
        try:
            self.supabase.storage.from_(self.storage_bucket).remove([file_path])
            return True
        except:
            return False
    
    async def get_media_library(
        self,
        folder: Optional[str] = None,
        limit: int = 50,
        offset: int = 0
    ) -> Dict[str, Any]:
        """Get media library files"""
        query = self.supabase.table("media_library").select("*", count="exact")
        
        if folder:
            query = query.eq("folder", folder)
        
        result = query.order("created_at", desc=True).range(offset, offset + limit - 1).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }

upload_service = UploadService()