<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\MembershipPeriod;
use App\Services\MembershipService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipFlowTest extends TestCase
{
    public function test_applicant_completes_and_submits_application_with_documents(): void
    {
        Storage::fake('private');
        $cat = $this->category(150000, [], ['requires_documents' => true]);
        $user = $this->memberWithProfile();

        $this->actingAs($user)->post('/account/application', [
            'membership_category_id' => $cat->id, 'first_name' => 'Abebe', 'last_name' => 'Kebede', 'phone' => '+251911000000',
            'region' => 'Addis Ababa', 'city' => 'Addis', 'institution' => 'TH', 'profession' => 'Physician', 'consent' => '1',
        ])->assertRedirect(route('member.application.edit'));

        $app = Application::firstOrFail();
        $this->post('/account/application/submit')->assertSessionHasErrors('application'); // documents required

        $this->post('/account/application/documents', ['document_type' => 'license', 'file' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf')])->assertSessionHas('success');
        $this->post('/account/application/documents', ['document_type' => 'license', 'file' => UploadedFile::fake()->create('bad.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('files.0');
        $doc = ApplicationDocument::firstOrFail();
        Storage::disk('private')->assertExists($doc->file_key);

        $this->post('/account/application/submit')->assertRedirect(route('member.dashboard'));
        $this->assertSame('submitted', $app->fresh()->state);
        $this->assertNotNull($app->fresh()->profile_snapshot);

        // cannot change once submitted
        $this->post('/account/application/documents', ['document_type' => 'id', 'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertForbidden();
    }

    public function test_officer_approval_issues_invoice_from_effective_fee_version(): void
    {
        $cat = $this->category(150000);
        // A future fee version must not be used yet.
        $cat->feeVersions()->create(['amount_minor' => 999900, 'currency' => 'ETB', 'effective_from' => now()->addMonth()->toDateString()]);
        $app = $this->submittedApplication(null, $cat);
        $officer = $this->staff('membership_officer');

        $this->actingAsStaff($officer)->get(route('admin.applications.show', $app))->assertOk();
        $this->assertSame('in_review', $app->fresh()->state);

        $this->post(route('admin.applications.decide', $app), ['decision' => 'approve'])->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(150000, $invoice->total_minor);
        $this->assertSame('open', $invoice->status);
        $this->assertSame('pending', Membership::firstOrFail()->status);
        $this->assertSame(150000, $invoice->fee_snapshot['amount_minor']);
    }

    public function test_correction_and_resubmission_and_rejection_need_reason(): void
    {
        $app = $this->submittedApplication();
        $officer = $this->staff('membership_officer');
        $this->actingAsStaff($officer)->post(route('admin.applications.decide', $app), ['decision' => 'reject'])->assertSessionHasErrors('reason');
        $this->post(route('admin.applications.decide', $app), ['decision' => 'correction', 'reason' => 'Upload license'])->assertRedirect();
        $this->assertSame('needs_correction', $app->fresh()->state);

        $this->actingAs($app->user)->post('/account/application/submit')->assertRedirect(route('member.dashboard'));
        $this->assertSame('submitted', $app->fresh()->state);

        $this->actingAsStaff($officer)->post(route('admin.applications.decide', $app), ['decision' => 'reject', 'reason' => 'Not eligible'])->assertRedirect();
        $this->assertSame('rejected', $app->fresh()->state);
        $this->assertSame(0, Invoice::count());
    }

    public function test_zero_fee_category_activates_as_waived_on_approval(): void
    {
        $app = $this->submittedApplication(null, $this->category(0));
        app(MembershipService::class)->approve($app, $this->staff('membership_officer'));
        $m = Membership::firstOrFail();
        $this->assertSame('active', $m->status);
        $this->assertSame('waiver', MembershipPeriod::firstOrFail()->source);
        $this->assertNotNull($app->user->profile->fresh()->member_no);
    }

    public function test_member_cannot_access_another_members_document(): void
    {
        Storage::fake('private');
        $app = $this->submittedApplication();
        $doc = $app->documents()->create(['document_type' => 'license', 'original_name' => 'l.pdf', 'file_key' => 'x/l.pdf', 'mime' => 'application/pdf', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64)]);
        $this->actingAs($this->memberWithProfile())->get(route('member.application.documents.show', $doc))->assertNotFound();
        $this->actingAsStaff($this->staff('content_editor'))->get(route('admin.documents.show', $doc))->assertForbidden();
    }

    public function test_early_renewal_extends_from_prior_expiry_and_preserves_history(): void
    {
        Carbon::setTestNow('2026-06-01 10:00:00');
        $cat = $this->category(100000);
        $user = $this->memberWithProfile();
        $service = app(MembershipService::class);
        $first = app(\App\Services\InvoiceService::class)->forMembership($user, $cat, 'new');
        $first->update(['status' => 'paid']);
        $service->applyPaidInvoice($first->fresh(), 'payment', 'test');
        $m = $user->fresh()->membership;
        $this->assertSame('2027-05-31', $m->ends_on->toDateString());

        Carbon::setTestNow('2027-05-01 10:00:00'); // 30 days early
        $renewal = $service->renewalInvoice($user->fresh());
        $this->assertSame('renewal', $renewal->purpose);
        $this->assertSame($renewal->id, $service->renewalInvoice($user->fresh())->id); // no duplicate open invoice
        $service->applyPaidInvoice($renewal->fresh(), 'payment', 'test');
        $m->refresh();
        $this->assertSame('2028-05-31', $m->ends_on->toDateString());
        $this->assertSame(2, $m->periods()->count());
        $memberNo = $user->profile->fresh()->member_no;
        $this->assertNotNull($memberNo);

        // Applying the same invoice twice is a no-op.
        $service->applyPaidInvoice($renewal->fresh(), 'payment', 'again');
        $this->assertSame(2, $m->periods()->count());
        $this->assertSame($memberNo, $user->profile->fresh()->member_no);
        Carbon::setTestNow();
    }

    public function test_late_renewal_policies(): void
    {
        Carbon::setTestNow('2026-06-01');
        $service = app(MembershipService::class);
        $m = new Membership(['ends_on' => '2026-03-31']);
        $fromPayment = new \App\Models\FeeVersion(['period_months' => 12, 'billing_period' => 'rolling', 'late_renewal_policy' => 'from_payment']);
        $fromExpiry = new \App\Models\FeeVersion(['period_months' => 12, 'billing_period' => 'rolling', 'late_renewal_policy' => 'from_prior_expiry']);
        $calendar = new \App\Models\FeeVersion(['period_months' => 12, 'billing_period' => 'calendar', 'late_renewal_policy' => 'from_payment']);

        [$s, $e] = $service->computePeriod($m, $fromPayment, now());
        $this->assertSame(['2026-06-01', '2027-05-31'], [$s->toDateString(), $e->toDateString()]);
        [$s, $e] = $service->computePeriod($m, $fromExpiry, now());
        $this->assertSame(['2026-04-01', '2027-03-31'], [$s->toDateString(), $e->toDateString()]);
        [$s, $e] = $service->computePeriod($m, $calendar, now());
        $this->assertSame(['2026-06-01', '2026-12-31'], [$s->toDateString(), $e->toDateString()]);
        Carbon::setTestNow();
    }

    public function test_expiry_and_reminder_commands(): void
    {
        $cat = $this->category(100000);
        $expired = $this->memberWithProfile();
        Membership::create(['user_id' => $expired->id, 'membership_category_id' => $cat->id, 'status' => 'active', 'starts_on' => now()->subYear(), 'ends_on' => now(config('society.timezone'))->subDay()->toDateString()]);
        $soon = $this->memberWithProfile();
        Membership::create(['user_id' => $soon->id, 'membership_category_id' => $cat->id, 'status' => 'active', 'starts_on' => now()->subYear(), 'ends_on' => now(config('society.timezone'))->addDays(30)->toDateString()]);

        $this->artisan('memberships:expire')->assertSuccessful();
        $this->assertSame('expired', $expired->membership->fresh()->status);

        $this->artisan('memberships:send-reminders')->assertSuccessful();
        $this->assertSame(1, $soon->invoices()->where('purpose', 'renewal')->count());
        $this->artisan('memberships:send-reminders')->assertSuccessful(); // no duplicate reminder/invoice the same day
        $this->assertSame(1, $soon->invoices()->count());
    }
}
