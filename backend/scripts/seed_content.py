"""
Seed dummy data for ESPHO CMS
"""
import sys
import os
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from database.supabase_client import get_supabase_admin
from datetime import datetime, timedelta

supabase = get_supabase_admin()

def seed_blogs():
    """Seed blog posts"""
    blogs = [
        {
            "title_en": "Advances in Pediatric Leukemia Treatment",
            "title_am": "በህጻናት የደም ነፃነት በሽታ ሕክምና እድገቶች",
            "content_en": "Recent breakthroughs in pediatric leukemia treatment have shown remarkable success rates. New targeted therapies and immunotherapy approaches are transforming outcomes for young patients...",
            "content_am": "በቅርብ ጊዜ በህጻናት የደም ነፃነት በሽታ ሕክምና ላይ የተደረጉ እድገቶች አስደናቂ ስኬት አሳይተዋል...",
            "excerpt_en": "New targeted therapies show promising results",
            "excerpt_am": "አዳዲስ የታለሙ ሕክምናዎች ተስፋ ሰጪ ውጤቶችን አሳይተዋል",
            "content_type": "blog",
            "status": "published",
            "slug": "advances-pediatric-leukemia-treatment",
            "featured_image": "https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=800",
            "is_featured": True,
            "published_at": datetime.now().isoformat()
        },
        {
            "title_en": "Understanding Childhood Cancer in Ethiopia",
            "title_am": "በኢትዮጵያ ውስጥ የህጻናት ካንሰርን መረዳት",
            "content_en": "Childhood cancer affects thousands of Ethiopian families each year. Early detection and proper treatment can significantly improve outcomes...",
            "content_am": "የህጻናት ካንሰር በየዓመቱ በኢትዮጵያ በሺዎች የሚቆጠሩ ቤተሰቦችን ይነካል...",
            "excerpt_en": "Early detection saves lives",
            "excerpt_am": "ቀደም ብሎ መለየት ህይወትን ያድናል",
            "content_type": "blog",
            "status": "published",
            "slug": "understanding-childhood-cancer-ethiopia",
            "featured_image": "https://images.unsplash.com/photo-1579684385127-1ef15d508118?w=800",
            "published_at": datetime.now().isoformat()
        },
        {
            "title_en": "The Role of Nutrition in Cancer Treatment",
            "title_am": "በካንሰር ሕክምና ውስጥ የአመጋገብ ሚና",
            "content_en": "Proper nutrition plays a crucial role in supporting children undergoing cancer treatment. Learn about the best dietary practices...",
            "content_am": "ትክክለኛ አመጋገብ በካንሰር ሕክምና ላይ ላሉ ህጻናት ድጋፍ ለመስጠት ወሳኝ ሚና ይጫወታል...",
            "excerpt_en": "Nutrition supports treatment success",
            "excerpt_am": "አመጋገብ የሕክምና ስኬትን ይደግፋል",
            "content_type": "blog",
            "status": "published",
            "slug": "nutrition-cancer-treatment",
            "featured_image": "https://images.unsplash.com/photo-1490645935967-10de6ba17061?w=800",
            "published_at": datetime.now().isoformat()
        }
    ]
    
    for blog in blogs:
        result = supabase.table("content").insert(blog).execute()
        print(f"✅ Created blog: {blog['title_en']}")

def seed_events():
    """Seed events"""
    events_content = [
        {
            "title_en": "Annual Pediatric Oncology Conference 2024",
            "title_am": "የ2024 ዓመታዊ የህጻናት ኦንኮሎጂ ኮንፈረንስ",
            "content_en": "Join us for our annual conference bringing together healthcare professionals, researchers, and advocates...",
            "content_am": "የጤና ባለሙያዎችን፣ ተመራማሪዎችን እና ተሟጋቾችን አንድ ላይ የሚያመጣ በዓመታዊ ኮንፈረንስ ይቀላቀሉን...",
            "excerpt_en": "Three-day conference on latest advances",
            "excerpt_am": "በቅርብ እድገቶች ላይ ባሉት ሦስት ቀናት ኮንፈረንስ",
            "content_type": "event",
            "status": "published",
            "slug": "annual-pediatric-oncology-conference-2024",
            "featured_image": "https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800",
            "published_at": datetime.now().isoformat()
        },
        {
            "title_en": "Childhood Cancer Awareness Workshop",
            "title_am": "የህጻናት ካንሰር ግንዛቤ ወርክሾፕ",
            "content_en": "A workshop dedicated to raising awareness about childhood cancer symptoms and early detection...",
            "content_am": "ስለ ህጻናት ካንሰር ምልክቶች እና ቀደም ብሎ መለየት ግንዛቤን ለማሳደግ የተዘጋጀ ወርክሾፕ...",
            "excerpt_en": "Learn about early warning signs",
            "excerpt_am": "ስለ ቀደምት ማስጠንቀቂያ ምልክቶች ይወቁ",
            "content_type": "event",
            "status": "published",
            "slug": "childhood-cancer-awareness-workshop",
            "featured_image": "https://images.unsplash.com/photo-1591115765373-5207764f72e7?w=800",
            "published_at": datetime.now().isoformat()
        }
    ]
    
    for event_content in events_content:
        result = supabase.table("content").insert(event_content).execute()
        content_id = result.data[0]['id']
        
        # Create event details
        event_details = {
            "content_id": content_id,
            "event_type": "conference" if "Conference" in event_content["title_en"] else "workshop",
            "event_mode": "in-person",
            "event_date": (datetime.now() + timedelta(days=30)).isoformat(),
            "event_end_date": (datetime.now() + timedelta(days=32)).isoformat(),
            "location_en": "Addis Ababa Conference Center",
            "location_am": "አዲስ አበባ የኮንፈረንስ ማእከል",
            "venue_en": "Bole, Addis Ababa, Ethiopia",
            "venue_am": "ቦሌ፣ አዲስ አበባ፣ ኢትዮጵያ",
            "max_participants": 200,
            "is_free": True
        }
        supabase.table("events").insert(event_details).execute()
        print(f"✅ Created event: {event_content['title_en']}")

def seed_publications():
    """Seed publications"""
    publications = [
        {
            "title_en": "Treatment Outcomes of Pediatric Acute Lymphoblastic Leukemia in Ethiopia",
            "title_am": "በኢትዮጵያ ውስጥ የህጻናት አጣዳፊ ሊምፎብላስቲክ ሉኪሚያ የሕክምና ውጤቶች",
            "abstract_en": "This study evaluates treatment outcomes for pediatric ALL patients in Ethiopian healthcare facilities over a five-year period...",
            "abstract_am": "ይህ ጥናት በአምስት ዓመት ጊዜ ውስጥ በኢትዮጵያ የጤና ተቋማት ውስጥ ለህጻናት ALL ታካሚዎች የሕክምና ውጤቶችን ይገመግማል...",
            "publication_type": "research_article",
            "authors": ["Dr. Amare Tesfaye", "Dr. Meron Bekele", "Dr. Samuel Tadesse"],
            "keywords": ["pediatric leukemia", "treatment outcomes", "Ethiopia", "ALL"],
            "journal_name": "Ethiopian Medical Journal",
            "volume": "61",
            "issue": "3",
            "pages": "245-256",
            "submission_status": "published",
            "approval_status": "approved",
            "published_at": datetime.now().isoformat()
        },
        {
            "title_en": "Challenges in Pediatric Oncology Care in Resource-Limited Settings",
            "title_am": "በምንጭ-የተገደበ አካባቢዎች ውስጥ በህጻናት ኦንኮሎጂ እንክብካቤ ውስጥ ያሉ ፈተናዎች",
            "abstract_en": "An analysis of challenges faced in providing pediatric oncology care in resource-limited healthcare settings...",
            "abstract_am": "በምንጭ-የተገደበ የጤና እንክብካቤ አካባቢዎች ውስጥ የህጻናት ኦንኮሎጂ እንክብካቤ በመስጠት ላይ ያሉ ፈተናዎች ትንተና...",
            "publication_type": "review_article",
            "authors": ["Dr. Tigist Hailu", "Dr. Daniel Mekonnen"],
            "keywords": ["pediatric oncology", "resource-limited", "challenges", "healthcare"],
            "journal_name": "African Journal of Oncology",
            "volume": "12",
            "issue": "2",
            "pages": "89-102",
            "submission_status": "published",
            "approval_status": "approved",
            "published_at": datetime.now().isoformat()
        }
    ]
    
    for pub in publications:
        result = supabase.table("publications").insert(pub).execute()
        print(f"✅ Created publication: {pub['title_en']}")

if __name__ == "__main__":
    print("🌱 Seeding dummy data...\n")
    
    print("📝 Creating blogs...")
    seed_blogs()
    
    print("\n📅 Creating events...")
    seed_events()
    
    print("\n📚 Creating publications...")
    seed_publications()
    
    print("\n✅ Dummy data seeded successfully!")
