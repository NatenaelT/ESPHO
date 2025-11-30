from typing import List, Dict, Any, Optional
from models.content_models import Content
from datetime import datetime, timezone

class ContentService:
    async def get_all_content(self, content_type: Optional[str] = None, status: Optional[str] = None) -> List[Dict[str, Any]]:
        """Get all content"""
        query = Content.find()
        
        if content_type:
            query = Content.find(Content.content_type == content_type)
        if status:
            query = Content.find(Content.status == status)
        
        contents = await query.to_list()
        return [self._content_to_dict(c) for c in contents]
    
    async def get_content_by_id(self, content_id: str) -> Optional[Dict[str, Any]]:
        """Get content by ID"""
        content = await Content.find_one(Content.id == content_id)
        return self._content_to_dict(content) if content else None
    
    async def get_content_by_slug(self, slug: str) -> Optional[Dict[str, Any]]:
        """Get content by slug"""
        content = await Content.find_one(Content.slug == slug)
        return self._content_to_dict(content) if content else None
    
    async def create_content(self, content_data: Dict[str, Any]) -> Dict[str, Any]:
        """Create new content"""
        content = Content(**content_data)
        await content.insert()
        return self._content_to_dict(content)
    
    async def update_content(self, content_id: str, content_data: Dict[str, Any]) -> Dict[str, Any]:
        """Update content"""
        content = await Content.find_one(Content.id == content_id)
        
        if not content:
            raise Exception("Content not found")
        
        for key, value in content_data.items():
            if hasattr(content, key):
                setattr(content, key, value)
        
        content.updated_at = datetime.now(timezone.utc)
        await content.save()
        
        return self._content_to_dict(content)
    
    async def delete_content(self, content_id: str) -> bool:
        """Delete content"""
        content = await Content.find_one(Content.id == content_id)
        if content:
            await content.delete()
            return True
        return False
    
    def _content_to_dict(self, content: Content) -> Dict[str, Any]:
        """Convert content to dict"""
        return {
            "id": content.id,
            "title_en": content.title_en,
            "title_am": content.title_am,
            "content_en": content.content_en,
            "content_am": content.content_am,
            "content_type": content.content_type,
            "status": content.status,
            "slug": content.slug,
            "featured_image": content.featured_image,
            "author_id": content.author_id,
            "created_at": content.created_at,
            "updated_at": content.updated_at
        }

content_service = ContentService()
