<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Post;
use App\Models\Resource;
use App\Models\Setting;
use App\Services\PrivateFiles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The society's real public content, taken from the current espho.org website:
 * about, vision, mission, strategic focus areas, stakeholders, executive committee,
 * the 2026 inauguration (programme, speakers, guest of honour), partners, sponsors,
 * gallery, contact details and social links. Safe to re-run: it updates in place
 * and unpublishes the synthetic "Sample ..." demo content.
 */
class SiteContentSeeder extends Seeder
{
    private string $dir;

    public function run(): void
    {
        $this->dir = database_path('seeders/site');

        $this->settings();
        $this->pages();
        $event = $this->inauguration();
        $this->people($event);
        $this->partners();
        $this->gallery();
        $this->retireSamples();
    }

    private function media(string $relative, string $alt): ?Media
    {
        $src = $this->dir.'/'.$relative;
        if (! is_file($src)) {
            return null;
        }
        $path = 'site/'.$relative;
        Storage::disk('public')->put($path, file_get_contents($src));

        return Media::updateOrCreate(['disk' => 'public', 'path' => $path], [
            'original_name' => basename($relative), 'mime' => mime_content_type($src) ?: 'image/jpeg',
            'size_bytes' => filesize($src), 'alt_text' => $alt, 'consent_confirmed' => true,
        ]);
    }

    private function settings(): void
    {
        $values = [
            'home.hero_title' => 'Redefining Pediatric Cancer Care',
            'home.hero_text' => 'Standing with every child against cancer. In Ethiopia, nearly 75% of children diagnosed with cancer are unable to access treatment. ESPHO is closing this gap through advocacy, capacity building, research and innovation.',
            'home.stats' => "6,000–8,000 | Ethiopian children develop cancer each year\nUnder 2,000 | receive appropriate care today\n25% | current access rate, and we are here to raise it\n60% | survival goal by 2030 (Global Childhood Cancer Initiative)",
            'contact.email' => 'info@espho.org',
            'contact.phone' => '+251 90 195 5111',
            'contact.address' => 'Lideta Woreda 7, Bole Road, Sengatera Bldg, 13-008B, Addis Ababa, Ethiopia',
            'social.facebook' => 'https://web.facebook.com/espho25',
            'social.telegram' => 'https://t.me/ESPHOE',
            'social.linkedin' => 'https://www.linkedin.com/company/ethiopian-society-of-pediatric-hematology-and-oncology/',
            'social.x' => 'https://x.com/esphoaddis',
            'social.youtube' => 'https://youtube.com/@espho2025',
        ];
        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }
    }

    private function page(string $slug, string $title, string $section, int $order, string $excerpt, string $body, bool $nav = true): void
    {
        Page::updateOrCreate(['slug' => $slug, 'locale' => 'en'], [
            'title' => $title, 'section' => $section, 'nav_order' => $order, 'excerpt' => $excerpt, 'body' => $body,
            'status' => 'published', 'visibility' => 'public', 'published_at' => Carbon::parse('2026-01-12'), 'show_in_nav' => $nav,
        ]);
    }

    private function pages(): void
    {
        $this->page('about', 'About ESPHO', 'about', 0,
            'Dedicated to transforming pediatric cancer care in Ethiopia through advocacy, research, and unwavering support.',
            "The Ethiopian Society of Pediatric Hematology and Oncology (ESPHO) is dedicated to improving survival and quality of life for children with cancer through specialized treatment, research advancement, and sustained advocacy.\n\n## Bridging the gap in pediatric care\n\n**6,000–8,000** Ethiopian children develop cancer each year, yet **fewer than 2,000** receive appropriate care. ESPHO exists to protect these children by strengthening clinical capacity, promoting mental health support, and advocating for accessible, high-quality services nationwide.\n\nESPHO supports the Global Childhood Cancer Initiative's goal of **60% survival by 2030**.");

        $this->page('mission', 'Our mission', 'about', 1, 'Universal access to quality pediatric cancer care.',
            'To ensure universal access to quality pediatric cancer care through global partnerships, research-driven practice, and equitable health systems.');

        $this->page('vision', 'Our vision', 'about', 2, 'Every child with cancer receives equitable, timely and effective care.',
            'A future where every child with cancer receives equitable, timely, and effective care, leading to healing, recovery, and a full life.');

        $this->page('objectives', 'Strategic focus areas', 'about', 3, 'Our work is guided by four core priorities.',
            "Our work is guided by four core priorities.\n\n## Awareness & advocacy\n\nPromoting understanding of childhood cancer and shaping national health policies.\n\n## Access to care\n\nExpanding pediatric oncology services and removing barriers to treatment.\n\n## Research & innovation\n\nStrengthening evidence-based care through data collection, studies, and registries.\n\n## Capacity building & partnerships\n\nExpanding pediatric hematology and oncology physicians and nurses, and fostering national and international collaboration.");

        $this->page('stakeholders', 'Target groups & stakeholders', 'about', 4, 'Building a collaborative ecosystem to transform pediatric cancer care.',
            "Building a collaborative ecosystem to transform pediatric cancer care.\n\n## Healthcare professionals\n\nEmpowering the frontline of pediatric oncology with specialized expertise.\n\n- Pediatric hematologists\n- Oncologists\n- Specialized nurses\n- Allied health workers\n\n## Institutions & government\n\nCollaborating with policy-makers and academic centers to build sustainable systems and national guidelines.\n\n- Ministry of Health\n- Research centers\n- University programs\n- Policy institutions\n\n## Strategic partners\n\nScaling global impact through shared resources and philanthropic support, towards the GCC 2030 goal of 60% survival.\n\n- The Aslan Project\n- TAPCCO & UNC\n- International NGOs\n- Community groups\n\n## Families & communities\n\nProviding essential advocacy and support systems for children with cancer.\n\n- Parents & caregivers\n- Advocacy groups\n- Support networks\n- Community education");

        $this->page('history', 'Our story', 'about', 5, 'Founded in 2026 to transform childhood cancer care in Ethiopia.',
            "ESPHO was officially inaugurated on **12 January 2026** at the Grand Eliana Hotel in Addis Ababa, an unprecedented gathering of national and global stakeholders committed to transforming pediatric cancer care in Ethiopia.\n\nThe inauguration marked a national commitment to ensure that every child, regardless of geography, has access to life-saving cancer treatment. Its five days focused on:\n\n- the implementation of the **National Cancer Control Plan (2025–2029)** and the roles of each stakeholder in reaching the **Global Childhood Cancer Initiative (GCC) 2030** goal of 60% survival;\n- **national guidelines** to standardize protocols for consistent, high-quality care nationwide;\n- a detailed evaluation of the **National Fellowship Program**, to train more pediatric hematology-oncology specialists.\n\n> \"Our mission is simple: to ensure society understands that cancer can be cured, and children can live healthy, normal lives.\"");

        $this->page('programs', 'Programs', 'programs', 0, 'How ESPHO turns its four priorities into action.',
            "ESPHO's programs follow its four strategic priorities: awareness and advocacy, access to care, research and innovation, and capacity building with partners.\n\n## National Fellowship Program\n\nTraining and producing more pediatric hematology-oncology specialists to expand access to care and strengthen the future of childhood cancer services in Ethiopia. The program's 10-year review was a core session of the 2026 inauguration.\n\n## National guidelines\n\nStandardizing treatment and supportive-care protocols to ensure consistent, high-quality care nationwide, through the society's technical working groups.\n\n## National Cancer Control Plan (2025–2029)\n\nWorking with the Ministry of Health and partners on the plan's pediatric goals, aligned with the Global Childhood Cancer Initiative target of 60% survival by 2030.");

        $this->page('advocacy', 'Awareness & advocacy', 'programs', 1, 'Promoting understanding of childhood cancer and shaping national health policy.',
            "Promoting understanding of childhood cancer and shaping national health policies.\n\nESPHO brings childhood cancer into the public spotlight so that families seek care early and society understands that cancer can be cured. With parents, caregivers, advocacy groups and support networks, the society works for community education and family advocacy.");

        $this->page('research', 'Research & innovation', 'programs', 2, 'Strengthening evidence-based care through data, studies and registries.',
            "Strengthening evidence-based care through data collection, studies, and registries.\n\nMembers share their publications, research projects and grants in the [knowledge hub](/knowledge-hub), so that Ethiopian evidence on childhood cancer is easy to find and build on.");

        // Pages the old site has no content for are hidden until the society supplies text.
        Page::whereIn('slug', ['leadership', 'constitution', 'membership-faq', 'fee-policy'])->where('body', 'like', '%Placeholder.%')
            ->update(['status' => 'unpublished']);

        $this->page('privacy', 'Privacy notice', 'policies', 1, 'How this portal handles your personal information.',
            "This notice explains how ESPHO handles personal information in this member portal.\n\n## What we collect\n\n- Account details: name, email address and password (stored only as a secure hash).\n- Membership details you provide: profession, specialty, institution, licence information and supporting documents.\n- Payment records: invoices, receipts and payment references. Card details are entered on Chapa's secure page and never reach this portal.\n- Anonymous site statistics: pages visited and where visitors came from. No IP addresses are stored.\n\n## Why we use it\n\nTo process membership applications, issue invoices and receipts, verify membership, send the notices you choose, and improve the website.\n\n## Who can see it\n\nOnly authorised ESPHO officers, each limited to what their role needs. The member directory shows your details only if you opt in.\n\n## Your choices\n\nYou can update your profile, choose your notifications, download a copy of your data or ask us to correct or delete it from **Account → Privacy**. Contact us at info@espho.org.");

        $this->page('terms', 'Terms of use', 'policies', 2, 'Conditions for using this website and member portal.',
            "By using this website and member portal you agree to:\n\n- provide accurate information in your profile and applications;\n- keep your password private and use two-step sign-in where offered;\n- share only content you have the right to share, and **never** upload identifiable patient information;\n- use members-only resources for professional purposes and not redistribute them without permission.\n\nESPHO may suspend accounts that break these terms. Content on this site is for professional information and does not replace clinical judgement.");

        $this->page('refund-policy', 'Payment & refund policy', 'policies', 3, 'Payments, receipts and refunds.',
            "## Paying\n\nMembership dues are paid in Ethiopian birr through Chapa (telebirr, CBE Birr, cards and other methods) or by approved bank transfer. A receipt is issued automatically once payment is confirmed.\n\n## Refunds\n\nTo request a refund, contact info@espho.org with your receipt number. Each refund is reviewed and approved by two finance officers and returned through the original payment method where possible. Dues for a membership period that has already started are not normally refundable.");

        $this->page('accessibility', 'Accessibility', 'policies', 4, 'Our commitment to accessible content.',
            "We want everyone to be able to use this website, including on older phones and slow connections.\n\n- Pages work with screen readers and keyboard navigation.\n- Text can be enlarged without breaking the layout.\n- The site can be installed as an app and keeps recently viewed pages available offline.\n\nIf something is hard to use, tell us at info@espho.org and we will fix it.");
    }

    private function inauguration(): Event
    {
        $event = Event::updateOrCreate(['slug' => 'espho-inauguration-2026', 'locale' => 'en'], [
            'type' => 'conference',
            'title' => 'ESPHO Official Inauguration 2026',
            'summary' => 'Because no child should die of cancer: the official launch of ESPHO, uniting medical professionals, stakeholders and survivors to bring childhood cancer into the public light across Ethiopia.',
            'body' => "This inauguration marked the official launch of the Ethiopian Society of Pediatric Hematology and Oncology (ESPHO), a defining milestone in transforming the pediatric cancer care landscape in Ethiopia. It brought together **20+ renowned local and international speakers** and **150+ invited guests**.\n\nA cornerstone of the summit was the implementation of the **National Cancer Control Plan (2025–2029)**, defining the roles of each stakeholder to align with the **Global Childhood Cancer Initiative (GCC) 2030** goal of a 60% survival rate. The **National Fellowship Program** was evaluated in detail, with the goal of training more pediatric hematology-oncology specialists.\n\n## Programme\n\n### Day 1 · 12 January 2026 · Inauguration & launch ceremony\n\n- 08:30 Arrival and registration\n- 10:25 Official inauguration of ESPHO, guest of honour from the Ministry of Health\n- 12:15 Keynote speeches: Prof. Aziza Shad, Prof. Jennifer Geel, Prof. Eric Bouffet\n- 19:15 Gala dinner\n\n### Day 2 · 13 January · Molecular genetics & neuro-oncology\n\n- 09:00 Pediatric neuro-oncology lecture, Prof. Eric Bouffet\n- 11:00 Palliative care in pediatric neuro-oncology\n- 15:30 Medulloblastoma protocols & finalization\n\n### Day 3 · 14 January · Treatment protocols & breakout sessions\n\n- 08:50 Adapting protocols in LMIC, Prof. Sheila Weitzman\n- 14:00 Technical Working Group (TWG) breakout sessions\n\n### Day 4 · 15 January · Fellowship program & clinical training\n\n- 08:30 Fellowship Program: 10-year review\n- 10:50 Education curriculum & research development\n\n### Day 5 · 16 January · ESPHO 2026 action plan & closing\n\n- 08:30 ESPHO 2026 action plan presentation\n- 11:30 Closing remarks (MOH, ESPHO, Aslan)",
            'starts_at' => Carbon::parse('2026-01-12 08:00', 'Africa/Addis_Ababa')->utc(),
            'ends_at' => Carbon::parse('2026-01-16 17:30', 'Africa/Addis_Ababa')->utc(),
            'location' => 'Grand Eliana Hotel, Churchill Ave, Addis Ababa',
            'is_online' => false, 'status' => 'published', 'visibility' => 'public',
            'published_at' => Carbon::parse('2025-12-01'), 'notified_at' => now(),
            'cover_media_id' => $this->media('gallery/gallery-6.jpg', 'A doctor examining a child')?->id,
        ]);

        $pdf = $this->dir.'/ESPHO_Full_Schedule_2026.pdf';
        if (is_file($pdf)) {
            $key = 'resources/site/ESPHO_Full_Schedule_2026.pdf';
            Storage::disk(PrivateFiles::DISK)->put($key, file_get_contents($pdf));
            Resource::updateOrCreate(['slug' => 'espho-inauguration-2026-programme', 'locale' => 'en'], [
                'type' => 'document', 'title' => 'ESPHO Inauguration 2026: full programme',
                'summary' => 'The official five-day programme of the ESPHO inauguration, 12–16 January 2026, Grand Eliana Hotel, Addis Ababa.',
                'authors' => 'ESPHO', 'year' => 2026, 'tags' => 'inauguration, programme, 2026',
                'file_key' => $key, 'file_name' => 'ESPHO_Full_Schedule_2026.pdf', 'file_mime' => 'application/pdf', 'file_size' => filesize($pdf),
                'status' => 'published', 'visibility' => 'public', 'published_at' => Carbon::parse('2025-12-01'), 'notified_at' => now(),
            ]);
        }

        return $event;
    }

    private function people(Event $event): void
    {
        $speakers = json_decode((string) file_get_contents($this->dir.'/speakers.json'), true) ?: [];
        $bioFor = fn (string $name) => collect($speakers)->first(fn ($s) => Str::startsWith(Str::slug($s['name']), Str::slug($name)))['bio'] ?? null;
        $photo = fn (string $img) => 'people/'.pathinfo($img, PATHINFO_FILENAME).'.jpg';

        $executive = [
            ['Dr. Abel Hailu', 'President', 'Lancet MCH and Surgical Center', 'DrAbelHailu'],
            ['Dr. Haileyesus Adam', 'Vice President', 'Addis Ababa University', 'DrHaileyesusAdam'],
            ['Dr. Mamude Dinkiye', 'General Secretary', 'St. Paul Millennium Medical College', 'DrMamudeDinkiye'],
            ['Dr. Tigist Chalachew', 'Chair, Public & International Relations', 'Lancet MCH and Surgical Center', 'DrTigistChalachew'],
            ['Dr. Mulualem Nigusie', 'Head of National Project Planning & Monitoring', 'Hawassa University', 'DrMulualemNigusie'],
            ['Dr. Gashaw Arega', 'CPID Director', 'Addis Ababa University', 'DrGashawArega'],
            ['Dr. Solomon Girma Taye', 'Assistant Executive', 'Hayat Hospital', 'DrSolomonGirma'],
            ['Mrs. Meaza Gashaw', 'Finance Lead', 'ESPHO', 'MrsMeazaGashaw'],
        ];
        foreach ($executive as $i => [$name, $role, $org, $img]) {
            Person::updateOrCreate(['group' => 'executive', 'slug' => Str::slug($name)], [
                'name' => $name, 'role_title' => $role, 'organization' => $org, 'sort_order' => $i, 'is_visible' => true,
                'bio' => $bioFor($name) ?? $bioFor(str_replace('Mulualem', 'Mulualeme', $name)),
                'photo_media_id' => $this->media("people/{$img}.jpg", $name)?->id,
            ]);
        }

        foreach ($speakers as $i => $s) {
            Person::updateOrCreate(['group' => $s['group'] === 'guest' ? 'guest' : 'speaker', 'slug' => Str::slug($s['name'])], [
                'name' => $s['name'], 'role_title' => $s['title'], 'bio' => $s['bio'], 'event_id' => $event->id,
                'sort_order' => $i, 'is_visible' => true, 'photo_media_id' => $this->media($photo($s['img']), $s['name'])?->id,
            ]);
        }
    }

    private function partners(): void
    {
        $partners = [
            1 => ['The Aslan Project', 'https://aslanproject.org'],
            2 => ['My Child Matters (Foundation S, The Sanofi Collective)', null],
            3 => ['SIOP, International Society of Paediatric Oncology', 'https://siop-online.org'],
            4 => ['TAPCCO', null],
            5 => ['University of North Carolina at Chapel Hill', 'https://www.unc.edu'],
            6 => ['Ministry of Health, Ethiopia', 'https://www.moh.gov.et'],
            7 => ["St. Jude Children's Research Hospital", 'https://www.stjude.org'],
            8 => ['ESH', null],
            9 => ["St. Paul's Hospital Millennium Medical College", null],
            10 => ['Addis Ababa University', 'https://www.aau.edu.et'],
            11 => ['University of Gondar', null],
            12 => ['Haramaya University', null],
            13 => ['Jimma University', null],
            14 => ['Bahir Dar University', null],
            15 => ['Mekelle University', null],
        ];
        foreach ($partners as $n => [$name, $web]) {
            $file = collect(glob($this->dir."/partners/partner-{$n}.*"))->first();
            Partner::updateOrCreate(['name' => $name, 'kind' => 'partner'], [
                'website' => $web, 'is_approved' => true, 'sort_order' => $n,
                'logo_media_id' => $file ? $this->media('partners/'.basename($file), $name.' logo')?->id : null,
            ]);
        }

        $sponsors = [1 => 'The Aslan Project', 2 => 'Apollo Hospitals', 3 => 'My Child Matters', 4 => "St. Jude Children's Research Hospital", 5 => 'MRC-ET Advanced Laboratory',
            6 => 'TAPCCO', 7 => 'Pioneer Diagnostic Center', 8 => 'ONCO', 9 => 'Manaaki Health Care', 10 => "St. Paul's Hospital Millennium Medical College", 11 => 'Sanofi'];
        foreach ($sponsors as $n => $name) {
            $file = collect(glob($this->dir.'/sponsors/sponsors-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT).'.*'))->first();
            Partner::updateOrCreate(['name' => $name, 'kind' => 'sponsor'], [
                'description' => 'Sponsor of the ESPHO Inauguration 2026', 'is_approved' => true, 'sort_order' => $n,
                'logo_media_id' => $file ? $this->media('sponsors/'.basename($file), $name.' logo')?->id : null,
            ]);
        }
    }

    private function gallery(): void
    {
        $items = [
            1 => ['care', 'Compassionate care', 'Working together for a healthy tomorrow'],
            2 => ['inspiration', 'A future in focus', 'The face of resilience and the reason behind our national commitment'],
            3 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            4 => ['inspiration', 'A future in focus', 'The face of resilience and the reason behind our national commitment'],
            5 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            6 => ['care', 'Compassionate care', 'Working together for a healthy tomorrow'],
            7 => ['inspiration', 'A future in focus', 'The face of resilience and the reason behind our national commitment'],
            8 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            9 => ['art', 'Brushes of hope', '"I am strong, I am brave, I will heal"'],
            10 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            11 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            12 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
            13 => ['art', 'Brushes of hope', 'Original artwork by our brave young warriors'],
        ];
        foreach ($items as $n => [$cat, $title, $caption]) {
            $media = $this->media("gallery/gallery-{$n}.jpg", $title);
            if ($media) {
                GalleryItem::updateOrCreate(['media_id' => $media->id], ['category' => $cat, 'title' => $title, 'caption' => $caption, 'sort_order' => $n, 'is_visible' => true]);
            }
        }
    }

    /** Synthetic demo content must not appear next to the real content. */
    private function retireSamples(): void
    {
        foreach ([Post::class, Event::class, Resource::class] as $model) {
            $model::where('title', 'like', 'Sample %')->where('status', 'published')->update(['status' => 'unpublished']);
        }
    }
}
