from typing import List, Dict, Any, Optional
from models.content_models import Publication

class PublicationService:
    async def get_all_publications(self, status: Optional[str] = None) -> List[Dict[str, Any]]:
        """Get all publications"""
        if status:
            pubs = await Publication.find(Publication.submission_status == status).to_list()
        else:
            pubs = await Publication.find_all().to_list()
        
        return [self._pub_to_dict(p) for p in pubs]
    
    async def get_publication_by_id(self, pub_id: str) -> Optional[Dict[str, Any]]:
        """Get publication by ID"""
        pub = await Publication.find_one(Publication.id == pub_id)
        return self._pub_to_dict(pub) if pub else None
    
    def _pub_to_dict(self, pub: Publication) -> Dict[str, Any]:
        return {
            "id": pub.id,
            "title_en": pub.title_en,
            "abstract_en": pub.abstract_en,
            "publication_type": pub.publication_type,
            "authors": pub.authors,
            "submission_status": pub.submission_status,
            "created_at": pub.created_at
        }

publication_service = PublicationService()
