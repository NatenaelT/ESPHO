<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Event;
use App\Models\FeeVersion;
use App\Models\MemberProfile;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Models\Role;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SYNTHETIC demo data for local development and staging only.
 * Every record is fictitious and labelled as sample content. Never run in production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'DemoPass2026';

    /** Set by `society:demo install --confirm-production` to allow a labelled demo on a live site. */
    public static bool $allowProduction = false;

    /** Password for every demo account. The demo command sets a random one. */
    public static ?string $password = null;

    /** When set, demo staff accounts get this shared TOTP secret so one authenticator entry works for all. */
    public static ?string $staffMfaSecret = null;

    /** Refresh sample data without changing existing demo accounts' passwords or 2FA. */
    public static bool $keepCredentials = false;

    public const STAFF = [
        ['admin@example.test', 'Demo Society Administrator', ['society_admin']],
        ['officer@example.test', 'Demo Membership Officer', ['membership_officer']],
        ['finance@example.test', 'Demo Finance Officer', ['finance_officer']],
        ['approver@example.test', 'Demo Finance Approver', ['finance_approver']],
        ['editor@example.test', 'Demo Content Editor', ['content_editor']],
        ['publisher@example.test', 'Demo Publisher', ['publisher']],
        ['sysadmin@example.test', 'Demo System Administrator', ['system_admin']],
    ];

    public function run(): void
    {
        if (App::isProduction() && ! self::$allowProduction) {
            throw new RuntimeException('DemoSeeder must not run in production. Use: php artisan society:demo install');
        }
        $password = self::$password ?? self::PASSWORD;
        $this->call(DatabaseSeeder::class);

        foreach (self::STAFF as [$email, $name, $roles]) {
            $u = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'terms_accepted_at' => now(), 'privacy_accepted_at' => now()]);
            if (self::$keepCredentials && ! $u->wasRecentlyCreated) {
                $u->roles()->syncWithoutDetaching(Role::whereIn('slug', $roles)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all());

                continue;
            }
            $u->forceFill(['email_verified_at' => now(), 'password' => $password, 'account_state' => 'active'])->save();
            if (self::$staffMfaSecret) {
                $u->forceFill(['mfa_secret' => self::$staffMfaSecret, 'mfa_enabled_at' => now(), 'mfa_recovery_codes' => []])->save();
            }
            $u->roles()->syncWithoutDetaching(Role::whereIn('slug', $roles)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all());
        }

        // Sample structure benchmarked against SIOP, ASPHO and ASH (see the membership benchmark doc).
        // Names, eligibility, voting rights and fees are SAMPLES for the society to approve.
        $cats = [
            // slug, type, name, description, eligibility, documents, voting, verify, reps, fee (minor), order, active
            ['full', 'individual', 'Full member (sample)', 'Physicians practising pediatric hematology-oncology.', 'Pediatric hematologist-oncologists, and pediatricians or other physicians whose main work is the care of children with blood disorders or cancer.', true, true, 'Medical license and specialty certificate or letter from employer', null, 150000, 1, true],
            ['associate', 'individual', 'Allied health member (sample)', 'Nurses and other health professionals in the care team.', 'Nurses, pharmacists, laboratory scientists, psychologists, social workers, nutritionists and other professionals working with children with blood disorders or cancer.', true, false, 'Professional license or letter from employer', null, 75000, 2, true],
            ['trainee', 'individual', 'Member in training (sample)', 'Residents and fellows. Up to 3 years, then moves to Full or Allied.', 'Residents and fellows in pediatrics, hematology or oncology, within five years of their basic qualification.', true, false, 'Letter from your programme director', null, 25000, 3, true],
            ['student', 'individual', 'Student member (sample)', 'Medical, nursing and health-science students.', 'Students enrolled in a medical, nursing or health-science programme in Ethiopia.', true, false, 'Student ID or letter from the dean', null, 10000, 4, true],
            ['international', 'individual', 'International member (sample)', 'Professionals working outside Ethiopia, including the diaspora.', 'Health professionals outside Ethiopia who support pediatric hematology-oncology in Ethiopia. Benchmark societies charge less for low- and lower-middle-income countries.', true, false, 'Professional license from your country', null, 300000, 5, true],
            ['emeritus', 'individual', 'Emeritus member (sample)', 'Retired members who want to stay involved.', 'Former members who have retired from full-time practice.', false, false, null, null, 25000, 6, true],
            ['honorary', 'individual', 'Honorary member (sample)', 'Conferred by the society. No dues.', 'Awarded by the general assembly for outstanding contribution. Not open for application.', false, false, null, null, 0, 7, false],
            ['institutional', 'organization', 'Institutional member (sample)', 'Hospitals, universities and NGOs supporting the mission.', 'Hospitals, treatment centres, universities, training institutions, NGOs and foundations working for children with blood disorders or cancer.', true, false, 'Registration or license certificate of the organization', 5, 1000000, 10, true],
            ['corporate', 'organization', 'Corporate partner (sample)', 'Companies that support the society\'s work.', 'Pharmaceutical, diagnostics and other companies. Partnership does not imply endorsement of products, and partners have no say in scientific content.', true, false, 'Business license', 3, 2500000, 11, true],
            ['friend', 'supporter', 'Friend of ESPHO (sample)', 'Parents, survivors, volunteers and the public.', 'Anyone who wants to support children with cancer and blood disorders in Ethiopia. No professional qualification needed.', false, false, null, null, 20000, 20, true],
        ];
        foreach ($cats as [$slug, $type, $name, $desc, $elig, $docs, $voting, $verify, $reps, $fee, $order, $active]) {
            $c = MembershipCategory::updateOrCreate(['slug' => $slug], [
                'member_type' => $type, 'name' => $name, 'description' => $desc, 'eligibility' => $elig."\n\n(Sample text – the society must approve eligibility rules.)",
                'benefits' => "- Access to member-only resources\n- Member directory (opt-in)\n- Event announcements and member rates\n\n(Sample text – to be approved.)",
                'requires_documents' => $docs, 'voting_rights' => $voting, 'verification_note' => $verify, 'representatives' => $reps, 'is_active' => $active, 'sort_order' => $order,
            ]);
            if (! $c->feeVersions()->exists()) {
                FeeVersion::create(['membership_category_id' => $c->id, 'amount_minor' => $fee, 'currency' => 'ETB', 'effective_from' => now()->subYear()->startOfYear(), 'billing_period' => 'rolling', 'period_months' => 12, 'grace_days' => 30, 'late_renewal_policy' => 'from_payment', 'notes' => 'DEMO fee – replace with the approved fee schedule']);
            }
        }

        $placeholder = "> **Placeholder.** This text must be supplied and approved by the society's authorised leadership before publication.\n\n";
        $pages = [
            ['about', 'About the society', 'about', 0, 'Who we are and what we do.'],
            ['mission', 'Mission', 'about', 1, 'Our mission statement.'],
            ['vision', 'Vision', 'about', 2, 'Our vision.'],
            ['objectives', 'Objectives', 'about', 3, 'What the society works towards.'],
            ['history', 'History', 'about', 4, 'How the society began.'],
            ['leadership', 'Leadership & committees', 'about', 5, 'Executive committee and working groups.'],
            ['constitution', 'Constitution & bylaws', 'about', 6, 'Governing documents.'],
            ['membership', 'Membership', 'membership', 0, 'Join a community of professionals.'],
            ['how-to-apply', 'How to apply', 'membership', 1, 'Step-by-step application guide.'],
            ['renewal', 'Renewing your membership', 'membership', 2, 'Renewal instructions and timelines.'],
            ['membership-faq', 'Membership FAQs', 'membership', 3, 'Answers to common questions.'],
            ['fee-policy', 'Fee policy', 'membership', 4, 'How dues are set and applied.'],
            ['programs', 'Programs', 'programs', 0, 'Society initiatives.'],
            ['advocacy', 'Advocacy', 'programs', 1, 'Policy and awareness work.'],
            ['research', 'Research & collaboration', 'programs', 2, 'Research activities and partnerships.'],
            ['privacy', 'Privacy notice', 'policies', 1, 'How we handle personal information.'],
            ['terms', 'Terms of use', 'policies', 2, 'Conditions for using this website.'],
            ['refund-policy', 'Payment & refund policy', 'policies', 3, 'Payments, receipts and refunds.'],
            ['accessibility', 'Accessibility', 'policies', 4, 'Our commitment to accessible content.'],
        ];
        foreach ($pages as [$slug, $title, $section, $order, $excerpt]) {
            $body = $placeholder;
            if ($slug === 'how-to-apply') {
                $body .= "1. Create an account and verify your email address.\n2. Complete your professional profile and choose a membership category.\n3. Upload supporting documents where your category requires them.\n4. Submit your application and track its status from your dashboard.\n5. Once approved, pay the invoice online with Chapa or by approved bank transfer.\n6. Download your receipt, membership card and certificate.";
            } elseif ($slug === 'renewal') {
                $body .= "Renewal reminders are sent before your membership ends. Renewing early extends your membership from your current end date, so no time is lost.";
            } else {
                $body .= 'Sample content for '.$title.'.';
            }
            Page::firstOrCreate(['slug' => $slug, 'locale' => 'en'], [
                'title' => $title, 'section' => $section, 'excerpt' => $excerpt, 'body' => $body, 'nav_order' => $order,
                'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subDays(30), 'show_in_nav' => in_array($section, ['about', 'policies'], true),
            ]);
        }

        $editor = User::where('email', 'editor@example.test')->first();
        for ($i = 1; $i <= 6; $i++) {
            $title = "Sample news item {$i}";
            Post::firstOrCreate(['slug' => Str::slug($title), 'locale' => 'en'], [
                'title' => $title, 'type' => $i % 3 === 0 ? 'announcement' : 'news',
                'excerpt' => 'Sample excerpt used to demonstrate the news layout. Replace with approved content.',
                'body' => "This is **synthetic sample content** for staging.\n\nIt demonstrates headings, lists and links.\n\n## Section heading\n\n- Point one\n- Point two",
                'status' => 'published', 'visibility' => $i === 6 ? 'members' : 'public', 'published_at' => now()->subDays($i * 5), 'author_id' => $editor?->id,
            ]);
        }
        $events = [
            ['Sample annual conference', 'conference', 40, 'Addis Ababa', false],
            ['Sample clinical skills workshop', 'workshop', 15, 'Online', true],
            ['Sample members\' webinar', 'webinar', 70, 'Online', true],
            ['Sample past symposium', 'conference', -60, 'Addis Ababa', false],
        ];
        foreach ($events as [$title, $type, $days, $loc, $online]) {
            Event::firstOrCreate(['slug' => Str::slug($title), 'locale' => 'en'], [
                'title' => $title, 'type' => $type, 'summary' => 'Synthetic event used for staging. Details to be confirmed by the society.',
                'body' => 'Programme, speakers and registration details will be announced.', 'starts_at' => now()->addDays($days)->setTime(9, 0), 'ends_at' => now()->addDays($days)->setTime(17, 0),
                'location' => $loc, 'is_online' => $online, 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subDays(10), 'author_id' => $editor?->id,
            ]);
        }
        $resources = [
            ['Sample clinical guideline', 'guideline', 'public'], ['Sample conference presentation', 'presentation', 'members'],
            ['Sample training module', 'training', 'members'], ['Sample annual report', 'document', 'public'], ['Sample journal article summary', 'publication', 'public'],
        ];
        foreach ($resources as [$title, $type, $vis]) {
            Resource::firstOrCreate(['slug' => Str::slug($title), 'locale' => 'en'], [
                'title' => $title, 'type' => $type, 'summary' => 'Synthetic resource used to demonstrate search and access control.', 'authors' => 'Sample Author',
                'year' => now()->year, 'tags' => 'sample, demo', 'status' => 'published', 'visibility' => $vis, 'published_at' => now()->subDays(3), 'author_id' => $editor?->id,
            ]);
        }

        // Synthetic members across states.
        $officer = User::where('email', 'officer@example.test')->first();
        $service = app(MembershipService::class);
        // Synthetic names (no Faker: it is a dev-only package and absent on the live server).
        $firstNames = ['Abebe', 'Selam', 'Dawit', 'Hiwot', 'Yonas', 'Meron', 'Samuel', 'Liya', 'Bereket', 'Tsion', 'Henok', 'Ruth', 'Kaleb', 'Mahlet', 'Elias', 'Saron', 'Nahom', 'Bethel'];
        $categories = MembershipCategory::whereIn('slug', ['full', 'associate', 'trainee'])->get();
        foreach (range(1, 18) as $n) {
            $email = "member{$n}@example.test";
            if ($existing = User::where('email', $email)->first()) {
                if (! self::$keepCredentials) {
                    $existing->forceFill(['password' => $password, 'account_state' => 'active'])->save();
                }

                continue;
            }
            $first = $firstNames[($n - 1) % count($firstNames)];
            $last = 'Demo'.$n;
            $u = User::create(['name' => "$first $last", 'email' => $email, 'password' => $password, 'terms_accepted_at' => now(), 'privacy_accepted_at' => now()]);
            $u->forceFill(['email_verified_at' => now()])->save();
            MemberProfile::forceCreate([
                'user_id' => $u->id, 'title' => 'Dr.', 'first_name' => $first, 'last_name' => $last, 'phone' => '+2519'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
                'region' => collect(config('society.regions'))->random(), 'city' => 'Sample City', 'institution' => 'Sample Hospital '.(($n % 4) + 1),
                'profession' => 'Physician', 'specialty' => 'Pediatric hematology-oncology', 'directory_opt_in' => $n % 2 === 0, 'consent_at' => now(),
            ]);
            $cat = $categories[$n % 3];
            $app = Application::create(['user_id' => $u->id, 'membership_category_id' => $cat->id, 'state' => 'draft', 'statement' => 'Synthetic application.']);
            if ($n <= 3) {
                continue; // drafts
            }
            $app->update(['state' => 'submitted', 'submitted_on' => now()->subDays(20 - $n)]);
            if ($n <= 6) {
                continue; // awaiting review
            }
            $invoice = $service->approve($app, $officer);
            if ($n <= 9) {
                continue; // approved, unpaid
            }
            // Demo-only: record a synthetic waiver-style activation so staging has active members.
            $invoice->update(['status' => 'waived', 'paid_at' => now(), 'fulfilled_at' => now()]);
            $service->applyPaidInvoice($invoice->fresh(), 'waiver', 'DEMO synthetic activation');
            if ($n >= 16) {
                $m = $u->membership;
                $m->update(['ends_on' => now()->addDays(20 - $n)->toDateString()]);
            }
        }
    }
}
