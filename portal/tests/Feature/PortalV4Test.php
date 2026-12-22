<?php

namespace Tests\Feature;

use App\Models\FeeVersion;
use App\Models\Invoice;
use App\Models\MembershipCategory;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Support\Appearance;
use App\Support\Navigation;
use Tests\TestCase;

class PortalV4Test extends TestCase
{
    public function test_staff_can_edit_a_fee_version(): void
    {
        $admin = $this->staff('society_admin');
        $category = $this->category(150000);
        $fee = $category->feeVersions()->first();

        $this->actingAsStaff($admin)->put(route('admin.categories.fees.update', [$category, $fee]), [
            'amount' => '10', 'effective_from' => $fee->effective_from->toDateString(),
            'billing_period' => 'rolling', 'period_months' => 12, 'grace_days' => 30, 'late_renewal_policy' => 'from_payment',
        ])->assertRedirect();

        $this->assertSame(1000, $fee->fresh()->amount_minor);
    }

    public function test_fee_version_delete_is_blocked_when_used_on_an_invoice(): void
    {
        $admin = $this->staff('society_admin');
        $category = $this->category(150000);
        $fee = $category->feeVersions()->first();
        $member = $this->memberWithProfile();
        Invoice::create(['number' => 'INV-1', 'user_id' => $member->id, 'membership_category_id' => $category->id, 'fee_version_id' => $fee->id,
            'purpose' => 'membership', 'total_minor' => $fee->amount_minor, 'currency' => 'ETB', 'issued_on' => now(), 'due_on' => now()->addDays(14), 'status' => 'open', 'fee_snapshot' => $fee->snapshot()]);

        $this->actingAsStaff($admin)->delete(route('admin.categories.fees.destroy', [$category, $fee]))->assertSessionHasErrors('fees');
        $this->assertModelExists($fee);
    }

    public function test_deleting_the_open_fee_reopens_the_previous_one(): void
    {
        $admin = $this->staff('society_admin');
        $category = $this->category(150000);
        $old = $category->feeVersions()->first();
        $old->update(['effective_to' => now()->subDay()->toDateString()]);
        $new = FeeVersion::create(['membership_category_id' => $category->id, 'amount_minor' => 1200, 'currency' => 'ETB',
            'effective_from' => now()->toDateString(), 'billing_period' => 'rolling', 'period_months' => 12, 'grace_days' => 30, 'late_renewal_policy' => 'from_payment']);

        $this->actingAsStaff($admin)->delete(route('admin.categories.fees.destroy', [$category, $new]))->assertRedirect();
        $this->assertModelMissing($new);
        $this->assertNull($old->fresh()->effective_to);
    }

    public function test_set_test_fees_command(): void
    {
        $this->category(150000);
        $this->category(300000);
        $this->artisan('fees:set-test --low=5 --high=15')->assertSuccessful();
        foreach (MembershipCategory::all() as $c) {
            $this->assertGreaterThanOrEqual(500, $c->effectiveFee()->amount_minor);
            $this->assertLessThanOrEqual(1500, $c->effectiveFee()->amount_minor);
        }
    }

    public function test_menu_item_show_hide_toggle(): void
    {
        $item = MenuItem::create(['menu' => 'main', 'label' => 'News', 'link' => '/news', 'audience' => 'everyone', 'sort_order' => 1, 'is_visible' => true]);
        $this->actingAsStaff($this->staff('society_admin'))->post(route('admin.menus.toggle', $item))->assertRedirect();
        $this->assertFalse($item->fresh()->is_visible);
        $this->actingAsStaff($this->staff('society_admin'))->post(route('admin.menus.toggle', $item))->assertRedirect();
        $this->assertTrue($item->fresh()->is_visible);
    }

    public function test_theme_can_be_customised_and_reset(): void
    {
        $admin = $this->staff('society_admin');
        $this->actingAsStaff($admin)->get(route('admin.appearance.theme.edit', 'classic'))->assertOk();

        $this->actingAsStaff($admin)->put(route('admin.appearance.theme.save', 'classic'), [
            'brand_hex' => '#aa0000', 'accent_hex' => '#00aa00', 'font' => 'serif', 'radius' => 'soft', 'page_bg' => '#fffbea',
        ])->assertRedirect();

        $theme = Appearance::themes()['classic'];
        $this->assertSame('#aa0000', strtolower($theme['brand'][6]));          // base kept exactly
        $this->assertStringContainsString('Charter', $theme['font']);          // serif stack applied
        $this->assertSame('#fffbea', $theme['page_bg']);
        $this->assertCount(11, $theme['brand']);                               // full ramp generated
        $this->assertStringContainsString('#aa0000', Appearance::css());

        $this->actingAsStaff($admin)->delete(route('admin.appearance.theme.reset', 'classic'))->assertRedirect();
        $this->assertSame(config('themes.themes.classic.page_bg'), Appearance::themes()['classic']['page_bg']);
    }

    public function test_invalid_theme_colour_is_rejected(): void
    {
        $this->actingAsStaff($this->staff('society_admin'))
            ->put(route('admin.appearance.theme.save', 'classic'), ['brand_hex' => 'red; } body{display:none'])
            ->assertSessionHasErrors('brand_hex');
    }

    public function test_hidden_menu_item_is_not_shown_on_the_site(): void
    {
        MenuItem::create(['menu' => 'main', 'label' => 'Secret page', 'link' => '/about', 'audience' => 'everyone', 'sort_order' => 1, 'is_visible' => false]);
        Navigation::forget();
        $this->get('/')->assertOk()->assertDontSee('Secret page');
    }

    public function test_pay_dues_removed_from_home_actions(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Pay dues');
    }

    protected function tearDown(): void
    {
        Setting::query()->delete();
        parent::tearDown();
    }
}
