<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\FeeVersion;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\MembershipPeriod;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    private function rules(?MembershipCategory $c = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:50', Rule::unique('membership_categories', 'slug')->ignore($c?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'eligibility' => ['nullable', 'string', 'max:15000'],
            'benefits' => ['nullable', 'string', 'max:15000'],
            'member_type' => ['required', Rule::in(array_keys(config('society.member_types')))],
            'requires_documents' => ['boolean'],
            'voting_rights' => ['boolean'],
            'verification_note' => ['nullable', 'string', 'max:300'],
            'representatives' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:999'],
        ];
    }

    public function index()
    {
        return view('admin.categories.index', ['categories' => MembershipCategory::withCount('feeVersions')->orderBy('sort_order')->get()->each(fn ($c) => $c->current_fee = $c->effectiveFee())]);
    }

    public function store(Request $request)
    {
        $request->merge(['requires_documents' => $request->boolean('requires_documents'), 'voting_rights' => $request->boolean('voting_rights'), 'member_type' => $request->input('member_type', 'individual'), 'is_active' => $request->boolean('is_active'), 'sort_order' => (int) $request->input('sort_order', 0)]);
        $c = MembershipCategory::create($request->validate($this->rules()));
        AuditLogger::record('category.created', $c, $c->toArray());

        return redirect()->route('admin.categories.edit', $c)->with('success', 'Category created. Add a fee version before members can be invoiced.');
    }

    public function edit(MembershipCategory $category, ?FeeVersion $editFee = null)
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'fees' => $category->feeVersions()->orderByDesc('effective_from')->get(),
            'current' => $category->effectiveFee(),
            'editFee' => $editFee && $editFee->membership_category_id === $category->id ? $editFee : null,
        ]);
    }

    public function update(Request $request, MembershipCategory $category)
    {
        $request->merge(['requires_documents' => $request->boolean('requires_documents'), 'voting_rights' => $request->boolean('voting_rights'), 'member_type' => $request->input('member_type', 'individual'), 'is_active' => $request->boolean('is_active'), 'sort_order' => (int) $request->input('sort_order', 0)]);
        $category->fill($request->validate($this->rules($category)));
        $diff = AuditLogger::diff($category);
        $category->save();
        AuditLogger::record('category.updated', $category, $diff);

        return back()->with('success', 'Category updated.');
    }

    private function feeRules(bool $futureOnly = true): array
    {
        return [
            'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'effective_from' => ['required', 'date', ...($futureOnly ? ['after_or_equal:today'] : [])],
            'billing_period' => ['required', 'in:rolling,calendar'],
            'period_months' => ['required_if:billing_period,rolling', 'integer', 'min:1', 'max:60'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:365'],
            'late_renewal_policy' => ['required', 'in:from_payment,from_prior_expiry'],
            'notes' => ['nullable', 'string', 'max:250'],
        ];
    }

    /** Fee versions are append-only; a new version closes the previous open-ended one. */
    public function storeFee(Request $request, MembershipCategory $category)
    {
        $data = $request->validate($this->feeRules());
        $from = Carbon::parse($data['effective_from']);
        if ($category->feeVersions()->whereDate('effective_from', '>=', $from->toDateString())->exists()) {
            return back()->withErrors(['effective_from' => 'A fee version already starts on or after this date.']);
        }

        DB::transaction(function () use ($category, $data, $from, $request) {
            $category->feeVersions()->whereNull('effective_to')->update(['effective_to' => $from->copy()->subDay()->toDateString()]);
            $fee = $category->feeVersions()->create([
                'amount_minor' => Money::toMinor($data['amount']),
                'currency' => 'ETB',
                'effective_from' => $from->toDateString(),
                'billing_period' => $data['billing_period'],
                'period_months' => (int) ($data['period_months'] ?? 12),
                'grace_days' => $data['grace_days'],
                'late_renewal_policy' => $data['late_renewal_policy'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            AuditLogger::record('fee_version.created', $fee, $fee->snapshot());
        });

        return back()->with('success', 'Fee version scheduled.');
    }

    /**
     * Change an existing fee version. Invoices already issued keep their own
     * snapshot, so this only affects invoices raised from now on — which is what
     * you want when correcting an amount or running a test fee.
     */
    public function updateFee(Request $request, MembershipCategory $category, FeeVersion $fee)
    {
        abort_unless($fee->membership_category_id === $category->id, 404);
        $data = $request->validate($this->feeRules(futureOnly: false));
        $from = Carbon::parse($data['effective_from']);
        if ($category->feeVersions()->whereKeyNot($fee->id)->whereDate('effective_from', $from->toDateString())->exists()) {
            return back()->withErrors(['edit_effective_from' => 'Another fee version already starts on this date.'])->withInput();
        }
        $before = $fee->snapshot();
        $fee->update([
            'amount_minor' => Money::toMinor($data['amount']),
            'effective_from' => $from->toDateString(),
            'billing_period' => $data['billing_period'],
            'period_months' => (int) ($data['period_months'] ?? 12),
            'grace_days' => $data['grace_days'],
            'late_renewal_policy' => $data['late_renewal_policy'],
            'notes' => $data['notes'] ?? null,
        ]);
        AuditLogger::record('fee_version.updated', $fee, ['from' => $before, 'to' => $fee->snapshot()]);

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Fee version updated. Invoices already issued are unchanged.');
    }

    /** Remove a fee version, unless an invoice was raised from it. */
    public function destroyFee(MembershipCategory $category, FeeVersion $fee)
    {
        abort_unless($fee->membership_category_id === $category->id, 404);
        if (Invoice::where('fee_version_id', $fee->id)->exists()) {
            return back()->withErrors(['fees' => 'This fee version was used on an invoice, so it cannot be deleted. Edit it or schedule a new version instead.']);
        }
        $wasOpen = $fee->effective_to === null;
        AuditLogger::record('fee_version.deleted', $fee, $fee->snapshot());
        $fee->delete();
        // If we removed the current open-ended version, reopen the latest remaining one so members can still be invoiced.
        if ($wasOpen && $latest = $category->feeVersions()->orderByDesc('effective_from')->first()) {
            $latest->update(['effective_to' => null]);
        }

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Fee version deleted.');
    }

    /** A level can be deleted only while nobody uses it; otherwise switch it off. */
    public function destroy(MembershipCategory $category)
    {
        $inUse = Membership::where('membership_category_id', $category->id)->exists()
            || Application::where('membership_category_id', $category->id)->exists()
            || MembershipPeriod::where('membership_category_id', $category->id)->exists()
            || Invoice::where('membership_category_id', $category->id)->exists();
        if ($inUse) {
            return back()->withErrors(['name' => 'This level is used by members or applications, so it cannot be deleted. Untick “Open for applications” to retire it instead.']);
        }
        AuditLogger::record('category.deleted', $category, ['name' => $category->name]);
        $category->feeVersions()->delete();
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Membership level deleted.');
    }
}
