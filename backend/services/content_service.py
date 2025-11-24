from typing import List, Dict, Any, Optional
from datetime import datetime
from database.supabase_client import get_supabase_admin
from slugify import slugify
import uuid

class ContentService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    def generate_slug(self, title: str) -> str:
        """Generate unique slug from title"""
        base_slug = slugify(title)
        slug = base_slug
        counter = 1
        
        while True:
            result = self.supabase.table("content").select("id").eq("slug", slug).execute()
            if not result.data:
                break
            slug = f"{base_slug}-{counter}"
            counter += 1
        
        return slug
    
    async def create_content(self, content_data: Dict[str, Any], author_id: str) -> Dict[str, Any]:
        """Create new content"""
        # Generate slug if not provided
        if not content_data.get("slug"):
            content_data["slug"] = self.generate_slug(content_data["title_en"])
        
        content_data["author_id"] = author_id
        content_data["created_at"] = datetime.utcnow().isoformat()
        content_data["updated_at"] = datetime.utcnow().isoformat()
        
        # Set published_at if status is published
        if content_data.get("status") == "published" and not content_data.get("published_at"):
            content_data["published_at"] = datetime.utcnow().isoformat()
        
        result = self.supabase.table("content").insert(content_data).execute()
        
        if result.data:
            # Create version
            await self.create_version(result.data[0]["id"], content_data, author_id, "Initial version")
            return result.data[0]
        
        raise Exception("Failed to create content")
    
    async def get_content(self, content_id: str) -> Optional[Dict[str, Any]]:
        """Get content by ID"""
        result = self.supabase.table("content").select(
            "*, users!author_id(full_name, profile_image)"
        ).eq("id", content_id).execute()
        
        if result.data:
            return result.data[0]
        return None
    
    async def get_content_by_slug(self, slug: str) -> Optional[Dict[str, Any]]:
        """Get content by slug"""
        result = self.supabase.table("content").select(
            "*, users!author_id(full_name, profile_image)"
        ).eq("slug", slug).execute()
        
        if result.data:
            return result.data[0]
        return None
    
    async def list_content(
        self,
        content_type: Optional[str] = None,
        status: Optional[str] = None,
        author_id: Optional[str] = None,
        limit: int = 20,
        offset: int = 0
    ) -> List[Dict[str, Any]]:
        """List content with filters"""
        query = self.supabase.table("content").select(
            "*, users!author_id(full_name, profile_image)",
            count="exact"
        )
        
        if content_type:
            query = query.eq("content_type", content_type)
        if status:
            query = query.eq("status", status)
        if author_id:
            query = query.eq("author_id", author_id)
        
        result = query.order("created_at", desc=True).range(offset, offset + limit - 1).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }
    
    async def update_content(self, content_id: str, content_data: Dict[str, Any], user_id: str) -> Dict[str, Any]:
        """Update content"""
        # Get current content
        current = await self.get_content(content_id)
        if not current:
            raise Exception("Content not found")
        
        content_data["updated_at"] = datetime.utcnow().isoformat()
        content_data["editor_id"] = user_id
        
        # Set published_at if status changed to published
        if content_data.get("status") == "published" and current.get("status") != "published":
            content_data["published_at"] = datetime.utcnow().isoformat()
        
        result = self.supabase.table("content").update(content_data).eq("id", content_id).execute()
        
        if result.data:
            # Create version
            await self.create_version(content_id, content_data, user_id, "Content updated")
            return result.data[0]
        
        raise Exception("Failed to update content")
    
    async def delete_content(self, content_id: str) -> bool:
        """Delete content"""
        result = self.supabase.table("content").delete().eq("id", content_id).execute()
        return bool(result.data)
    
    async def create_version(
        self,
        content_id: str,
        content_data: Dict[str, Any],
        user_id: str,
        change_summary: str
    ):
        """Create content version"""
        # Get current version count
        versions = self.supabase.table("content_versions").select(
            "version_number"
        ).eq("content_id", content_id).order("version_number", desc=True).limit(1).execute()
        
        version_number = 1
        if versions.data:
            version_number = versions.data[0]["version_number"] + 1
        
        version_data = {
            "content_id": content_id,
            "version_number": version_number,
            "title_en": content_data.get("title_en"),
            "title_am": content_data.get("title_am"),
            "content_en": content_data.get("content_en"),
            "content_am": content_data.get("content_am"),
            "changed_by": user_id,
            "change_summary": change_summary
        }
        
        self.supabase.table("content_versions").insert(version_data).execute()
    
    async def increment_views(self, content_id: str):
        """Increment view count"""
        self.supabase.rpc("increment", {
            "table_name": "content",
            "row_id": content_id,
            "column_name": "views"
        }).execute()
    
    async def toggle_like(self, content_id: str, user_id: str) -> Dict[str, Any]:
        """Toggle like on content"""
        # Check if already liked
        existing = self.supabase.table("content_likes").select("*").eq(
            "content_id", content_id
        ).eq("user_id", user_id).execute()
        
        if existing.data:
            # Unlike
            self.supabase.table("content_likes").delete().eq(
                "content_id", content_id
            ).eq("user_id", user_id).execute()
            
            # Decrement likes count
            content = await self.get_content(content_id)
            new_likes = max(0, (content.get("likes") or 0) - 1)
            self.supabase.table("content").update({"likes": new_likes}).eq("id", content_id).execute()
            
            return {"liked": False, "likes": new_likes}
        else:
            # Like
            self.supabase.table("content_likes").insert({
                "content_id": content_id,
                "user_id": user_id
            }).execute()
            
            # Increment likes count
            content = await self.get_content(content_id)
            new_likes = (content.get("likes") or 0) + 1
            self.supabase.table("content").update({"likes": new_likes}).eq("id", content_id).execute()
            
            return {"liked": True, "likes": new_likes}
    
    # Category Management
    async def create_category(self, category_data: Dict[str, Any]) -> Dict[str, Any]:
        """Create category"""
        if not category_data.get("slug"):
            category_data["slug"] = slugify(category_data["name_en"])
        
        result = self.supabase.table("categories").insert(category_data).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to create category")
    
    async def list_categories(self, parent_id: Optional[str] = None) -> List[Dict[str, Any]]:
        """List categories"""
        query = self.supabase.table("categories").select("*")
        
        if parent_id:
            query = query.eq("parent_id", parent_id)
        else:
            query = query.is_("parent_id", "null")
        
        result = query.order("display_order").execute()
        return result.data or []
    
    async def update_category(self, category_id: str, category_data: Dict[str, Any]) -> Dict[str, Any]:
        """Update category"""
        result = self.supabase.table("categories").update(category_data).eq("id", category_id).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to update category")
    
    async def delete_category(self, category_id: str) -> bool:
        """Delete category"""
        result = self.supabase.table("categories").delete().eq("id", category_id).execute()
        return bool(result.data)

content_service = ContentService()