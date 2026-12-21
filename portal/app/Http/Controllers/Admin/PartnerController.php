<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Partner;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Partner listing. Only publishers may approve a partner for public display. */
class PartnerController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'website' => ['nullable', 'url:https,http', 'max:300'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_media_id' => ['nullable', 'exists:media,id'],
            'sort_order' => ['integer', 'min:0', 'max:999'],
        ];
    }

    public function index()
    {
        return view('admin.partners.index', ['partners' => Partner::with('logo')->orderBy('sort_order')->get(), 'media' => Media::latest()->take(50)->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['sort_order' => (int) $request->input('sort_order', 0)]);
        $partner = Partner::create($request->validate($this->rules()) + ['is_approved' => false]);
        AuditLogger::record('partner.created', $partner, ['name' => $partner->name]);

        return back()->with('success', 'Partner added. A publisher must approve it before it is shown publicly.');
    }

    public function update(Request $request, Partner $partner)
    {
        $request->merge(['sort_order' => (int) $request->input('sort_order', 0), 'is_approved' => $request->boolean('is_approved')]);
        $partner->fill($request->validate($this->rules() + ['is_approved' => ['boolean']]));
        $diff = AuditLogger::diff($partner);
        $partner->save();
        AuditLogger::record('partner.updated', $partner, $diff);

        return back()->with('success', 'Partner updated.');
    }

    public function destroy(Partner $partner)
    {
        AuditLogger::record('partner.deleted', $partner, ['name' => $partner->name]);
        $partner->delete();

        return back()->with('success', 'Partner removed.');
    }
}
