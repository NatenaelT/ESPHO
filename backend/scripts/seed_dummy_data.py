#!/usr/bin/env python3
"""
Seed dummy data for ESPHO CMS
"""
import sys
from pathlib import Path
sys.path.append(str(Path(__file__).parent.parent))

from database.supabase_client import get_supabase_admin
from datetime import datetime, timedelta
import random

supabase = get_supabase_admin()

def seed_categories():
    """Seed categories"""
    categories = [
        {"name_en": "Pediatric Oncology", "name_am": "የህፃናት ካንሰር", "slug": "pediatric-oncology", "color": "#ef4444"},
        {"name_en": "Research", "name_am": "ምርምር", "slug": "research", "color": "#3b82f6"},
        {"name_en": "Clinical Trials", "name_am": "ክሊኒካዊ ሙከራዎች", "slug": "clinical-trials", "color": "#8b5cf6"},
        {"name_en": "Education", "name_am": "ትምህርት", "slug": "education", "color": "#10b981"},
        {"name_en": "Treatment", "name_am": "ህክምና", "slug": "treatment", "color": "#f59e0b"},
    ]
    
    print("Seeding categories...")
    for cat in categories:
        try:
            supabase.table("categories").insert(cat).execute()
        except:
            pass  # Already exists
    print("✓ Categories seeded")

def seed_blogs():
    """Seed blog posts"""
    blogs = [
        {
            "title_en": "Understanding Pediatric Leukemia: A Comprehensive Guide",
            "title_am": "የህፃናት ሉኪሚያን መረዳት: አጠቃላይ መመሪያ",
            "content_en": "Leukemia is the most common cancer in children and adolescents. This comprehensive guide covers symptoms, diagnosis, and treatment options...",
            "content_am": "ሉኪሚያ በህፃናት እና በወጣቶች ውስጥ በጣም የተለመደ ካንሰር ነው...",
            "excerpt_en": "A comprehensive guide to understanding pediatric leukemia",
            "content_type": "blog",
            "status": "published",
            "slug": "understanding-pediatric-leukemia",
            "tags": ["leukemia", "cancer", "treatment"],
            "is_featured": True,
            "published_at": (datetime.utcnow() - timedelta(days=5)).isoformat()
        },
        {
            "title_en": "Latest Advances in Childhood Cancer Treatment",
            "title_am": "በህፃናት ካንሰር ህክምና ውስጥ የቅርብ ጊዜ እድገቶች",
            "content_en": "Recent breakthroughs in pediatric oncology are giving hope to families worldwide. New targeted therapies and immunotherapies are showing remarkable results...",
            "content_am": "በህፃናት ኦንኮሎጂ ውስጥ የቅርብ ጊዜ እድገቶች በዓለም ዙሪያ ላሉ ቤተሰቦች ተስፋ እየሰጡ ነው...",
            "excerpt_en": "Exploring the latest advances in pediatric cancer treatment",
            "content_type": "blog",
            "status": "published",
            "slug": "latest-advances-childhood-cancer",
            "tags": ["treatment", "research", "innovation"],
            "is_featured": True,
            "published_at": (datetime.utcnow() - timedelta(days=3)).isoformat()
        },
        {
            "title_en": "Supporting Families Through Pediatric Cancer Journey",
            "title_am": "በህፃናት ካንሰር ጉዞ ውስጥ ቤተሰቦችን መደገፍ",
            "content_en": "The emotional and practical challenges families face when a child is diagnosed with cancer are immense. This article provides guidance on support systems...",
            "content_am": "ልጅ በካንሰር ሲታወቅ ቤተሰቦች የሚገጥማቸው ስሜታዊ እና ተግባራዊ ፈተናዎች በጣም ትልቅ ናቸው...",
            "excerpt_en": "How to support families dealing with pediatric cancer",
            "content_type": "blog",
            "status": "published",
            "slug": "supporting-families-pediatric-cancer",
            "tags": ["support", "family", "counseling"],
            "published_at": (datetime.utcnow() - timedelta(days=7)).isoformat()
        },
        {
            "title_en": "Nutritional Guidelines for Children Undergoing Cancer Treatment",
            "title_am": "በካንሰር ህክምና ላይ ላሉ ህፃናት የአመጋገብ መመሪያዎች",
            "content_en": "Proper nutrition is crucial for children undergoing cancer treatment. This guide provides evidence-based nutritional recommendations...",
            "content_am": "በካንሰር ህክምና ውስጥ ላሉ ህፃናት ትክክለኛ አመጋገብ ወሳኝ ነው...",
            "excerpt_en": "Evidence-based nutritional guidelines for pediatric cancer patients",
            "content_type": "blog",
            "status": "published",
            "slug": "nutritional-guidelines-cancer-treatment",
            "tags": ["nutrition", "treatment", "wellness"],
            "published_at": (datetime.utcnow() - timedelta(days=10)).isoformat()
        },
        {
            "title_en": "The Role of Early Detection in Pediatric Cancer",
            "title_am": "በህፃናት ካንሰር ውስጥ የቀድሞ ማወቂያ ሚና",
            "content_en": "Early detection can significantly improve outcomes in pediatric cancer. Learn about warning signs and when to seek medical attention...",
            "content_am": "ቀደም ብሎ ማወቅ በህፃናት ካንሰር ውጤቶች ላይ ከፍተኛ መሻሻል ያመጣል...",
            "excerpt_en": "Understanding the importance of early cancer detection in children",
            "content_type": "blog",
            "status": "published",
            "slug": "early-detection-pediatric-cancer",
            "tags": ["screening", "diagnosis", "prevention"],
            "published_at": (datetime.utcnow() - timedelta(days=14)).isoformat()
        }
    ]
    
    print("Seeding blogs...")
    # Get first user as author
    users = supabase.table("users").select("id").limit(1).execute()
    if not users.data:
        print("⚠ No users found. Please register a user first.")
        return
    
    author_id = users.data[0]["id"]
    
    for blog in blogs:
        blog["author_id"] = author_id
        try:
            supabase.table("content").insert(blog).execute()
        except Exception as e:
            print(f"Error seeding blog: {e}")
    print("✓ Blogs seeded")

def seed_events():
    """Seed events"""
    events_content = [
        {
            "title_en": "Annual Pediatric Hemato-Oncology Conference 2024",
            "title_am": "ዓመታዊ የህፃናት ሄማቶ-ኦንኮሎጂ ኮንፈረንስ 2024",
            "content_en": "Join us for the premier gathering of pediatric hemato-oncology professionals in Ethiopia. This year's conference will feature international speakers, research presentations, and networking opportunities.",
            "content_am": "በኢትዮጵያ ውስጥ ዋና የህፃናት ሄማቶ-ኦንኮሎጂ ባለሙያዎች ስብሰባ ይቀላቀሉን...",
            "excerpt_en": "The premier pediatric oncology conference in Ethiopia",
            "content_type": "event",
            "status": "published",
            "slug": "annual-conference-2024",
            "tags": ["conference", "networking", "research"],
            "published_at": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Webinar: New Frontiers in CAR-T Cell Therapy",
            "title_am": "ዌቢናር: በCAR-T ሴል ሕክምና ውስጥ አዳዲስ ድንበሮች",
            "content_en": "An online seminar exploring the latest developments in CAR-T cell therapy for pediatric cancers. Open to all healthcare professionals.",
            "content_am": "ለህፃናት ካንሰሮች የCAR-T ሴል ህክምና የቅርብ ጊዜ እድገቶችን የሚመረምር የመስመር ላይ ሴሚናር...",
            "excerpt_en": "Online seminar on CAR-T cell therapy advances",
            "content_type": "event",
            "status": "published",
            "slug": "webinar-car-t-therapy",
            "tags": ["webinar", "immunotherapy", "education"],
            "published_at": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Clinical Skills Workshop: Bone Marrow Aspiration",
            "title_am": "የክሊኒካል ክህሎት አውደ ጥናት: የአጥንት መቅኒ መምረጥ",
            "content_en": "Hands-on training workshop for healthcare professionals on bone marrow aspiration techniques. Limited seats available.",
            "content_am": "ለጤና ባለሙያዎች በአጥንት መቅኒ መምረጥ ቴክኒኮች ላይ ተግባራዊ ስልጠና አውደ ጥናት...",
            "excerpt_en": "Practical training on bone marrow procedures",
            "content_type": "event",
            "status": "published",
            "slug": "workshop-bone-marrow",
            "tags": ["workshop", "training", "clinical-skills"],
            "published_at": datetime.utcnow().isoformat()
        }
    ]
    
    events_data = [
        {
            "event_date": (datetime.utcnow() + timedelta(days=45)).isoformat(),
            "event_end_date": (datetime.utcnow() + timedelta(days=47)).isoformat(),
            "location_en": "Addis Ababa, Ethiopia",
            "location_am": "አዲስ አበባ, ኢትዮጵያ",
            "venue_en": "Hilton Hotel",
            "venue_am": "ሂልተን ሆቴል",
            "event_type": "conference",
            "event_mode": "in-person",
            "max_participants": 200,
            "is_free": False,
            "price": 5000,
            "currency": "ETB",
            "organizer_name": "ESPHO",
            "organizer_email": "events@espho.org"
        },
        {
            "event_date": (datetime.utcnow() + timedelta(days=15)).isoformat(),
            "event_end_date": (datetime.utcnow() + timedelta(days=15)).isoformat(),
            "location_en": "Online",
            "location_am": "በመስመር ላይ",
            "event_type": "webinar",
            "event_mode": "virtual",
            "meeting_link": "https://zoom.us/j/example",
            "max_participants": 500,
            "is_free": True,
            "organizer_name": "ESPHO Education Committee"
        },
        {
            "event_date": (datetime.utcnow() + timedelta(days=30)).isoformat(),
            "event_end_date": (datetime.utcnow() + timedelta(days=30)).isoformat(),
            "location_en": "Addis Ababa, Ethiopia",
            "location_am": "አዲስ አበባ, ኢትዮጵያ",
            "venue_en": "Black Lion Hospital",
            "venue_am": "ጥቁር አንበሳ ሆስፒታል",
            "event_type": "workshop",
            "event_mode": "in-person",
            "max_participants": 30,
            "is_free": False,
            "price": 2000,
            "currency": "ETB",
            "organizer_name": "ESPHO Training Committee"
        }
    ]
    
    print("Seeding events...")
    users = supabase.table("users").select("id").limit(1).execute()
    if not users.data:
        return
    
    author_id = users.data[0]["id"]
    
    for i, event_content in enumerate(events_content):
        event_content["author_id"] = author_id
        try:
            content_result = supabase.table("content").insert(event_content).execute()
            if content_result.data:
                events_data[i]["content_id"] = content_result.data[0]["id"]
                supabase.table("events").insert(events_data[i]).execute()
        except Exception as e:
            print(f"Error seeding event: {e}")
    print("✓ Events seeded")

def seed_publications():
    """Seed publications"""
    publications = [
        {
            "title_en": "Efficacy of Modified BFM Protocol in Ethiopian Children with Acute Lymphoblastic Leukemia",
            "abstract_en": "Background: Acute lymphoblastic leukemia (ALL) is the most common childhood cancer. This study evaluates the efficacy of a modified BFM protocol in Ethiopian children. Methods: Retrospective cohort study of 120 children treated between 2019-2023. Results: Overall survival rate of 68% at 3 years, comparable to regional standards.",
            "authors": ["Dr. Abebe Tesfaye", "Dr. Sara Mohammed", "Dr. Daniel Kebede"],
            "publication_date": "2023-11-15",
            "journal_name": "Ethiopian Medical Journal",
            "volume": "61",
            "issue": "4",
            "pages": "245-254",
            "doi": "10.4314/emj.v61i4.2",
            "publication_type": "journal_article",
            "keywords": ["leukemia", "pediatric", "Ethiopia", "BFM protocol"],
            "approval_status": "approved",
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Nutritional Status and Outcomes in Pediatric Cancer Patients: A Single Center Study",
            "abstract_en": "Objective: To assess the impact of nutritional status on treatment outcomes in pediatric cancer patients. Methods: Prospective study of 85 patients. Results: Malnutrition associated with increased treatment complications and reduced survival.",
            "authors": ["Dr. Hanna Solomon", "Dr. Yonas Alemayehu"],
            "publication_date": "2023-09-20",
            "journal_name": "African Journal of Pediatric Oncology",
            "volume": "5",
            "issue": "2",
            "pages": "112-120",
            "publication_type": "journal_article",
            "keywords": ["nutrition", "pediatric cancer", "outcomes"],
            "approval_status": "approved",
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Challenges in Diagnosing Pediatric Brain Tumors in Resource-Limited Settings",
            "abstract_en": "Introduction: Brain tumors are the second most common pediatric malignancy. This review discusses diagnostic challenges in Ethiopia. Discussion: Limited access to MRI and specialized pathology creates diagnostic delays. Recommendations for improving diagnostic capacity are provided.",
            "authors": ["Dr. Getachew Haile", "Dr. Mekdes Assefa", "Dr. John Smith"],
            "publication_date": "2023-07-10",
            "journal_name": "Journal of Global Oncology",
            "volume": "9",
            "pages": "78-85",
            "doi": "10.1200/JGO.23.00045",
            "publication_type": "journal_article",
            "keywords": ["brain tumors", "diagnosis", "resource-limited", "Ethiopia"],
            "approval_status": "approved",
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Long-term Survivors of Childhood Cancer in Ethiopia: Quality of Life Assessment",
            "abstract_en": "Purpose: To evaluate quality of life (QoL) in long-term survivors of childhood cancer. Methods: Cross-sectional study of 50 survivors. Results: Most survivors reported good overall QoL, but challenges in education and employment persist.",
            "authors": ["Dr. Tigist Worku", "Dr. Belayneh Kedir"],
            "publication_date": "2023-05-15",
            "journal_name": "Pediatric Blood & Cancer",
            "volume": "70",
            "issue": "3",
            "doi": "10.1002/pbc.29876",
            "publication_type": "journal_article",
            "keywords": ["survivorship", "quality of life", "pediatric cancer"],
            "approval_status": "approved",
            "is_featured": True,
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Patterns of Pediatric Solid Tumors in Ethiopia: A 10-Year Review",
            "abstract_en": "Background: Limited data exists on pediatric solid tumors in Ethiopia. Objectives: To describe patterns and outcomes. Methods: Retrospective review of 250 cases. Results: Wilms tumor most common, followed by neuroblastoma and retinoblastoma.",
            "authors": ["Dr. Solomon Admasu", "Dr. Ruth Tekle"],
            "publication_date": "2023-03-20",
            "journal_name": "East African Medical Journal",
            "volume": "100",
            "issue": "1",
            "pages": "34-42",
            "publication_type": "journal_article",
            "keywords": ["solid tumors", "epidemiology", "Ethiopia", "pediatric"],
            "approval_status": "approved",
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Implementation of Pain Management Protocols in Pediatric Oncology: Ethiopian Experience",
            "abstract_en": "Background: Pain management is crucial in pediatric oncology. This study describes implementation of standardized pain protocols. Results: Improved pain control and patient satisfaction after protocol implementation.",
            "authors": ["Dr. Almaz Desta", "Dr. Tewodros Hailu"],
            "publication_date": "2024-01-10",
            "journal_name": "Journal of Pediatric Oncology Nursing",
            "volume": "41",
            "issue": "1",
            "pages": "23-30",
            "publication_type": "journal_article",
            "keywords": ["pain management", "protocols", "quality improvement"],
            "approval_status": "approved",
            "published_online_date": datetime.utcnow().isoformat()
        },
        {
            "title_en": "Barriers to Timely Treatment in Pediatric Cancer: A Qualitative Study",
            "abstract_en": "Introduction: Treatment delays impact outcomes in pediatric cancer. Methods: Qualitative interviews with 30 families. Findings: Financial constraints, distance to treatment centers, and cultural beliefs identified as major barriers. Recommendations for addressing these challenges are discussed.",
            "authors": ["Dr. Meseret Abera", "Dr. Fasika Amare"],
            "publication_date": "2023-12-05",
            "journal_name": "BMC Cancer",
            "volume": "23",
            "doi": "10.1186/s12885-023-11234-5",
            "publication_type": "journal_article",
            "keywords": ["access to care", "barriers", "qualitative research"],
            "approval_status": "pending_approval",
        }
    ]
    
    print("Seeding publications...")
    users = supabase.table("users").select("id").limit(1).execute()
    if not users.data:
        return
    
    submitter_id = users.data[0]["id"]
    
    for pub in publications:
        pub["submitter_id"] = submitter_id
        if pub.get("approval_status") == "approved":
            pub["reviewer_id"] = submitter_id
            pub["reviewed_at"] = datetime.utcnow().isoformat()
        try:
            supabase.table("publications").insert(pub).execute()
        except Exception as e:
            print(f"Error seeding publication: {e}")
    print("✓ Publications seeded")

def main():
    print("🌱 Starting ESPHO CMS Data Seeding...")
    print("=" * 50)
    
    seed_categories()
    seed_blogs()
    seed_events()
    seed_publications()
    
    print("=" * 50)
    print("✅ Dummy data seeding complete!")
    print("\nSeeded:")
    print("  - 5 Categories")
    print("  - 5 Blog posts")
    print("  - 3 Events")
    print("  - 7 Publications (6 approved, 1 pending)")
    print("\nYou can now test the application with realistic data!")

if __name__ == "__main__":
    main()
