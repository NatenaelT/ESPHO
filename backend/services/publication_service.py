from typing import List, Dict, Any, Optional
from datetime import datetime
from database.supabase_client import get_supabase_admin

class PublicationService:
    def __init__(self):
        self.supabase = get_supabase_admin()
    
    async def submit_publication(self, publication_data: Dict[str, Any], submitter_id: str) -> Dict[str, Any]:
        """Submit publication for review"""
        publication_data["submitter_id"] = submitter_id
        publication_data["approval_status"] = "pending_approval"
        publication_data["created_at"] = datetime.utcnow().isoformat()
        
        result = self.supabase.table("publications").insert(publication_data).execute()
        
        if result.data:
            # Create publication authors if provided
            if publication_data.get("author_details"):
                await self.add_authors(result.data[0]["id"], publication_data["author_details"])
            
            return result.data[0]
        raise Exception("Failed to submit publication")
    
    async def get_publication(self, publication_id: str) -> Optional[Dict[str, Any]]:
        """Get publication by ID"""
        result = self.supabase.table("publications").select(
            "*, users!submitter_id(full_name, profile_image), publication_authors(*)"
        ).eq("id", publication_id).execute()
        
        if result.data:
            return result.data[0]
        return None
    
    async def list_publications(
        self,
        approval_status: Optional[str] = None,
        submitter_id: Optional[str] = None,
        limit: int = 20,
        offset: int = 0
    ) -> Dict[str, Any]:
        """List publications"""
        query = self.supabase.table("publications").select(
            "*, users!submitter_id(full_name, profile_image)",
            count="exact"
        )
        
        if approval_status:
            query = query.eq("approval_status", approval_status)
        if submitter_id:
            query = query.eq("submitter_id", submitter_id)
        
        result = query.order("created_at", desc=True).range(
            offset, offset + limit - 1
        ).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }
    
    async def update_publication(
        self,
        publication_id: str,
        publication_data: Dict[str, Any]
    ) -> Dict[str, Any]:
        """Update publication"""
        publication_data["updated_at"] = datetime.utcnow().isoformat()
        
        result = self.supabase.table("publications").update(
            publication_data
        ).eq("id", publication_id).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to update publication")
    
    async def review_publication(
        self,
        publication_id: str,
        reviewer_id: str,
        decision: str,  # approved, rejected, revision_requested
        comments: Optional[str] = None
    ) -> Dict[str, Any]:
        """Review publication"""
        update_data = {
            "approval_status": decision,
            "reviewer_id": reviewer_id,
            "reviewer_comments": comments,
            "reviewed_at": datetime.utcnow().isoformat(),
            "updated_at": datetime.utcnow().isoformat()
        }
        
        # If approved, set published date
        if decision == "approved":
            update_data["published_online_date"] = datetime.utcnow().isoformat()
        
        result = self.supabase.table("publications").update(
            update_data
        ).eq("id", publication_id).execute()
        
        # Create review record
        review_data = {
            "publication_id": publication_id,
            "reviewer_id": reviewer_id,
            "decision": decision,
            "comments": comments,
            "review_status": "completed",
            "reviewed_at": datetime.utcnow().isoformat()
        }
        
        self.supabase.table("publication_reviews").insert(review_data).execute()
        
        if result.data:
            return result.data[0]
        raise Exception("Failed to review publication")
    
    async def add_authors(self, publication_id: str, authors: List[Dict[str, Any]]):
        """Add authors to publication"""
        author_records = []
        for idx, author in enumerate(authors):
            author_records.append({
                "publication_id": publication_id,
                "author_name": author.get("name"),
                "author_email": author.get("email"),
                "author_orcid": author.get("orcid"),
                "affiliation": author.get("affiliation"),
                "is_corresponding": author.get("is_corresponding", False),
                "author_order": idx + 1
            })
        
        if author_records:
            self.supabase.table("publication_authors").insert(author_records).execute()
    
    async def increment_views(self, publication_id: str):
        """Increment view count"""
        pub = await self.get_publication(publication_id)
        if pub:
            new_views = (pub.get("views") or 0) + 1
            self.supabase.table("publications").update(
                {"views": new_views}
            ).eq("id", publication_id).execute()
    
    async def track_download(self, publication_id: str, user_id: Optional[str] = None, ip_address: Optional[str] = None):
        """Track publication download"""
        download_data = {
            "publication_id": publication_id,
            "user_id": user_id,
            "ip_address": ip_address
        }
        
        self.supabase.table("publication_downloads").insert(download_data).execute()
        
        # Increment download count
        pub = await self.get_publication(publication_id)
        if pub:
            new_downloads = (pub.get("download_count") or 0) + 1
            self.supabase.table("publications").update(
                {"download_count": new_downloads}
            ).eq("id", publication_id).execute()
    
    async def get_knowledge_hub(
        self,
        limit: int = 50,
        offset: int = 0,
        search: Optional[str] = None
    ) -> Dict[str, Any]:
        """Get approved publications for Knowledge Hub"""
        query = self.supabase.table("publications").select(
            "*, users!submitter_id(full_name), publication_authors(*)",
            count="exact"
        ).eq("approval_status", "approved")
        
        if search:
            query = query.or_(f"title_en.ilike.%{search}%,abstract_en.ilike.%{search}%")
        
        result = query.order("publication_date", desc=True).range(
            offset, offset + limit - 1
        ).execute()
        
        return {
            "data": result.data or [],
            "count": result.count or 0
        }
    
    async def delete_publication(self, publication_id: str) -> bool:
        """Delete publication"""
        result = self.supabase.table("publications").delete().eq("id", publication_id).execute()
        return bool(result.data)

publication_service = PublicationService()
