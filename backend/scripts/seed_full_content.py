"""
Seed complete ESPHO content based on provided information
"""
import sys
import os
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from database.supabase_client import get_supabase_admin
from datetime import datetime, timedelta

supabase = get_supabase_admin()

def seed_pages():
    """Seed static pages"""
    pages = [
        {
            "title_en": "About ESPHO",
            "title_am": "ስለ ESPHO",
            "slug": "about",
            "content_en": """
            <h2>Vision & Mission</h2>
            <h3>Our Vision</h3>
            <p>A nation where no child dies from treatable blood disorders or cancer, and where every child receives timely, high-quality, and equitable care.</p>
            
            <h3>Our Mission</h3>
            <p>To advance pediatric hematology and oncology in Ethiopia through:</p>
            <ul>
                <li>Strengthening clinical excellence and early diagnosis</li>
                <li>Expanding access to quality treatment for all children</li>
                <li>Supporting families with education, counseling, and psychosocial care</li>
                <li>Building the capacity of healthcare providers across the country</li>
                <li>Promoting research, innovation, and evidence-based practice</li>
                <li>Advocating for national policies that protect children with cancer and blood disorders</li>
            </ul>
            """,
            "content_am": """
            <h2>ራዕይ እና ተልእኮ</h2>
            <h3>ራዕያችን</h3>
            <p>ምንም ልጅ ከሚታከሙ የደም በሽታዎች ወይም ካንሰር አይሞትም፣ እና እያንዳንዱ ልጅ በጊዜው፣ ከፍተኛ ጥራት ያለው እና ፍትሃዊ እንክብካቤ የሚያገኝበት ሀገር።</p>
            
            <h3>ተልእኮአችን</h3>
            <p>በኢትዮጵያ ውስጥ የህጻናት ሄማቶሎጂ እና ኦንኮሎጂን ለማሻሻል:</p>
            <ul>
                <li>ክሊኒካዊ ብልጽግና እና ቀደም ብሎ መለየትን ማጠናከር</li>
                <li>ለሁሉም ህጻናት የጥራት ሕክምና ተደራሽነትን ማስፋት</li>
                <li>ቤተሰቦችን በትምህርት፣ በምክር እና በስነ-ልቦና እንክብካቤ መደገፍ</li>
                <li>በሀገር ውስጥ የጤና እንክብካቤ አቅራቢዎችን አቅም መገንባት</li>
                <li>ምርምርን፣ ፈጠራን እና በማስረጃ ላይ የተመሰረተ ልምምድን ማስተዋወቅ</li>
                <li>ህጻናትን ካንሰር እና የደም በሽታዎች የሚጠብቁ ብሄራዊ ፖሊሲዎችን ማሳደግ</li>
            </ul>
            """,
            "content_type": "page",
            "status": "published"
        },
        {
            "title_en": "Services & Programs",
            "title_am": "አገልግሎቶች እና ፕሮግራሞች",
            "slug": "services",
            "content_en": """
            <h2>What We Do</h2>
            <p>ESPHO leads nationwide efforts to improve the care of pediatric blood disorders and cancers through:</p>
            
            <h3>1. Clinical Support & Guidelines</h3>
            <ul>
                <li>Standardized diagnosis and treatment protocols</li>
                <li>National referral pathways</li>
                <li>Multidisciplinary care models</li>
            </ul>
            
            <h3>2. Capacity Building</h3>
            <ul>
                <li>Training for pediatricians, nurses, lab professionals, and residents</li>
                <li>Fellowship and scholarship support</li>
                <li>Continuous professional development (CPD) programs</li>
            </ul>
            
            <h3>3. Family & Patient Support</h3>
            <ul>
                <li>Psychosocial counseling</li>
                <li>Caregiver education</li>
                <li>Medication and diagnostic support (where available)</li>
            </ul>
            
            <h3>4. Advocacy & Awareness</h3>
            <ul>
                <li>National campaigns for early warning signs of childhood cancer</li>
                <li>World Sickle Cell Day and World Childhood Cancer Day activities</li>
                <li>Partnerships with hospitals, NGOs, and government bodies</li>
            </ul>
            
            <h3>5. Research & Innovation</h3>
            <ul>
                <li>National registry development</li>
                <li>Collaborative research projects</li>
                <li>Evidence-based policy recommendations</li>
            </ul>
            """,
            "content_am": """
            <h2>የምናደርገው ምንድን ነው</h2>
            <p>ESPHO የህጻናት የደም በሽታዎችን እና ካንሰርን እንክብካቤ ለማሻሻል በሀገር አቀፍ ደረጃ ጥረቶችን ይመራል:</p>
            
            <h3>1. ክሊኒካዊ ድጋፍ እና መመሪያዎች</h3>
            <ul>
                <li>ደረጃውን የጠበቀ የምርመራ እና የህክምና ፕሮቶኮሎች</li>
                <li>ብሄራዊ የማጣቀሻ መንገዶች</li>
                <li>የብዙ ዘርፍ እንክብካቤ ሞዴሎች</li>
            </ul>
            
            <h3>2. አቅም ግንባታ</h3>
            <ul>
                <li>ለህጻናት ሐኪሞች፣ ነርሶች፣ የላብራቶሪ ባለሙያዎች እና ነዋሪዎች ስልጠና</li>
                <li>የእርዳታ እና የስኮላርሺፕ ድጋፍ</li>
                <li>ቀጣይነት ያለው ሙያዊ ልማት (CPD) ፕሮግራሞች</li>
            </ul>
            
            <h3>3. የቤተሰብ እና የታካሚ ድጋፍ</h3>
            <ul>
                <li>የስነ-ልቦና ምክር</li>
                <li>የተንከባካቢ ትምህርት</li>
                <li>የመድሃኒት እና የምርመራ ድጋፍ (የሚገኝበት)</li>
            </ul>
            """,
            "content_type": "page",
            "status": "published"
        },
        {
            "title_en": "Get Involved",
            "title_am": "ይሳተፉ",
            "slug": "get-involved",
            "content_en": """
            <h2>Join Our Movement</h2>
            
            <h3>💝 Donate Now</h3>
            <p>Your contribution brings hope. It supports diagnostics, training, family counseling, and lifesaving treatments.</p>
            <p><strong>One donation can help save a child's life.</strong></p>
            
            <h3>🙋 Become a Member / Volunteer</h3>
            <p>Join ESPHO's community of professionals, caregivers, and advocates.</p>
            <p>Members gain access to CPD sessions, research networks, and training opportunities.</p>
            
            <h3>📣 Advocate for Equity</h3>
            <p>Be a voice for children. Help raise awareness about childhood cancer and blood disorders across Ethiopia.</p>
            
            <h3>📝 Join ESPHO Network</h3>
            <p>A collaborative platform connecting clinicians, researchers, and supporters dedicated to improving child health outcomes.</p>
            """,
            "content_am": """
            <h2>እንቅስቃሴአችንን ይቀላቀሉ</h2>
            
            <h3>💝 አሁን ይለግሱ</h3>
            <p>የእርስዎ አስተዋጽኦ ተስፋ ያመጣል። ምርመራዎችን፣ ስልጠናዎችን፣ የቤተሰብ ምክሮችን እና ህይወት አድን ህክምናዎችን ይደግፋል።</p>
            <p><strong>አንድ ልገሳ የልጅን ህይወት ለማዳን ይረዳል።</strong></p>
            
            <h3>🙋 አባል ይሁኑ / በፈቃደኝነት ይሳተፉ</h3>
            <p>የESPHO የባለሙያዎች፣ ተንከባካቢዎች እና ተሟጋቾች ማህበረሰብ ይቀላቀሉ።</p>
            <p>አባላት የCPD ክፍለ-ጊዜዎችን፣ የምርምር አውታረ መረቦችን እና የስልጠና እድሎችን ያገኛሉ።</p>
            """,
            "content_type": "page",
            "status": "published"
        },
        {
            "title_en": "Contact Us",
            "title_am": "ያግኙን",
            "slug": "contact",
            "content_en": """
            <h2>Ethiopian Society of Pediatric Hematology & Oncology (ESPHO)</h2>
            <p>📍 Addis Ababa, Ethiopia</p>
            <p>📧 Email: info@espho.org</p>
            <p>📞 Phone: +251 XXX XXX XXX</p>
            
            <p>For membership, volunteering, partnerships, or support, we are here to help.</p>
            """,
            "content_am": """
            <h2>የኢትዮጵያ የህጻናት ሄማቶሎጂ እና ኦንኮሎጂ ማህበር (ESPHO)</h2>
            <p>📍 አዲስ አበባ፣ ኢትዮጵያ</p>
            <p>📧 ኢሜል: info@espho.org</p>
            <p>📞 ስልክ: +251 XXX XXX XXX</p>
            
            <p>ለአባልነት፣ ለበጎ ፈቃደኝነት፣ ለአጋርነት፣ ወይም ለድጋፍ፣ እኛ ለእርዳታ እዚህ ነን።</p>
            """,
            "content_type": "page",
            "status": "published"
        }
    ]
    
    for page in pages:
        # Check if exists
        existing = supabase.table("content").select("id").eq("slug", page["slug"]).execute()
        if existing.data:
            print(f"  ⏭️  Page '{page['title_en']}' already exists")
        else:
            supabase.table("content").insert(page).execute()
            print(f"  ✅ Created page: {page['title_en']}")

def seed_patient_stories():
    """Seed patient stories"""
    stories = [
        {
            "title_en": "Eyob's Journey: From Diagnosis to Hope",
            "title_am": "የእዮብ ጉዞ፡ ከምርመራ እስከ ተስፋ",
            "content_en": """
            <p>At age 7, Eyob was diagnosed with acute lymphoblastic leukemia. His family traveled from a rural area to Addis Ababa for treatment.</p>
            <p>"We were terrified," says his mother. "But the doctors at ESPHO-supported facilities gave us hope and a treatment plan."</p>
            <p>After two years of chemotherapy and unwavering family support, Eyob is now in remission and back in school—a testament to early diagnosis and dedicated care.</p>
            """,
            "content_am": """
            <p>በ7 ዓመቱ እዮብ በአጣዳፊ ሊምፎብላስቲክ ሉኪሚያ ታወቀ። ቤተሰቡ ለህክምና ከገጠር አካባቢ ወደ አዲስ አበባ ተጓዘ።</p>
            <p>"በጣም ፈርተናል" ትላለች እናቱ። "ግን በESPHO የሚደገፉ ተቋማት ውስጥ ያሉ ሐኪሞች ተስፋ እና የህክምና እቅድ ሰጡን።"</p>
            <p>ከሁለት ዓመት ኬሞቴራፒ እና ያልተለወጠ የቤተሰብ ድጋፍ በኋላ፣ እዮብ አሁን በማገገሚያ ላይ ነው እና ወደ ትምህርት ቤት ተመልሷል።</p>
            """,
            "excerpt_en": "7-year-old Eyob's journey from leukemia diagnosis to remission",
            "excerpt_am": "የ7 ዓመቱ እዮብ ከሉኪሚያ ምርመራ እስከ ማገገሚያ ጉዞ",
            "content_type": "blog",
            "status": "published",
            "slug": "eyob-journey-hope",
            "featured_image": "https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?w=800",
            "tags": ["patient-story", "leukemia", "hope"],
            "is_featured": True,
            "published_at": datetime.now().isoformat()
        },
        {
            "title_en": "Meron's Fight Against Sickle Cell Disease",
            "title_am": "የመሮን ትግል ከሲክል ሴል በሽታ ጋር",
            "content_en": """
            <p>Meron, a 10-year-old girl with sickle cell disease, used to miss school frequently due to painful crises.</p>
            <p>Through ESPHO's family education program, her parents learned how to prevent crises and recognize warning signs early.</p>
            <p>"Now we know what to do," her father says. "Meron is stronger, happier, and rarely misses school."</p>
            <p>This story shows the power of education and proper disease management.</p>
            """,
            "content_am": """
            <p>መሮን፣ የ10 ዓመት ልጅ በሲክል ሴል በሽታ፣ በተደጋጋሚ በህመም ቀውሶች ምክንያት ትምህርት ቤት ታመልጥ ነበር።</p>
            <p>በESPHO የቤተሰብ ትምህርት ፕሮግራም በኩል፣ ወላጆቿ ቀውሶችን እንዴት መከላከል እና የማስጠንቀቂያ ምልክቶችን ቀደም ብለው እንደሚለዩ ተማሩ።</p>
            <p>"አሁን ምን ማድረግ እንዳለብን እናውቃለን" ይላል አባቷ። "መሮን ጠንካራ፣ ደስተኛ እና እምብዛም ትምህርት ቤት አታመልጥም።"</p>
            """,
            "excerpt_en": "How family education transformed Meron's life with sickle cell disease",
            "excerpt_am": "የቤተሰብ ትምህርት የመሮንን ህይወት በሲክል ሴል በሽታ እንዴት እንደለወጠ",
            "content_type": "blog",
            "status": "published",
            "slug": "meron-sickle-cell-story",
            "featured_image": "https://images.unsplash.com/photo-1516627145497-ae6968895b74?w=800",
            "tags": ["patient-story", "sickle-cell", "education"],
            "published_at": datetime.now().isoformat()
        }
    ]
    
    for story in stories:
        existing = supabase.table("content").select("id").eq("slug", story["slug"]).execute()
        if existing.data:
            print(f"  ⏭️  Story '{story['title_en']}' already exists")
        else:
            supabase.table("content").insert(story).execute()
            print(f"  ✅ Created story: {story['title_en']}")

if __name__ == "__main__":
    print("🌱 Seeding complete ESPHO content...\n")
    
    print("📄 Creating pages...")
    seed_pages()
    
    print("\n📖 Creating patient stories...")
    seed_patient_stories()
    
    print("\n✅ Complete content seeded successfully!")
    print("\n⚠️  DATABASE UPDATED - Please migrate to Supabase if needed")
