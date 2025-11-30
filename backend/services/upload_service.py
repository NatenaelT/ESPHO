from typing import Dict, Any
import os

class UploadService:
    async def upload_file(self, file_data: bytes, filename: str) -> Dict[str, Any]:
        """Upload file (simplified stub for now)"""
        # TODO: Implement actual file upload logic
        return {
            "url": f"/uploads/{filename}",
            "filename": filename
        }

upload_service = UploadService()
