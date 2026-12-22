<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Support\Appearance;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Theme picker and homepage section layout. */
class AppearanceController extends Controller
{
    public function index()
    {
        return view('admin.appearance.index', [
            'themes' => Appearance::themes(),
            'current' => (string) Setting::get('appearance.theme', config('themes.default')),
            'sections' => Appearance::sections(),
            'overrides' => Appearance::overrides(),
        ]);
    }

    /** The colour, font and corner editor for one theme. */
    public function editTheme(string $theme)
    {
        abort_unless(isset(config('themes.themes')[$theme]), 404);

        return view('admin.appearance.theme', [
            'key' => $theme,
            'base' => config('themes.themes')[$theme],
            'live' => Appearance::themes()[$theme],
            'override' => Appearance::override($theme),
        ]);
    }

    public function saveTheme(Request $request, string $theme)
    {
        abort_unless(isset(config('themes.themes')[$theme]), 404);
        $hex = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'brand_hex' => $hex,
            'accent_hex' => $hex,
            'page_bg' => $hex,
            'font' => ['nullable', Rule::in(array_keys(config('themes.fonts')))],
            'heading_font' => ['nullable', Rule::in(array_keys(config('themes.fonts')))],
            'radius' => ['nullable', Rule::in(array_keys(config('themes.radius')))],
        ]);
        $clean = array_filter($data, fn ($v) => $v !== null && $v !== '');

        $all = Appearance::overrides();
        if ($clean) {
            $all[$theme] = $clean;
        } else {
            unset($all[$theme]);
        }
        Setting::put('appearance.theme_overrides', $all, $request->user()->id);
        AuditLogger::record('appearance.theme_customised', null, ['theme' => $theme, 'fields' => array_keys($clean)]);

        return redirect()->route('admin.appearance')->with('success', 'Theme “'.config('themes.themes')[$theme]['name'].'” updated.');
    }

    public function resetTheme(Request $request, string $theme)
    {
        $all = Appearance::overrides();
        unset($all[$theme]);
        Setting::put('appearance.theme_overrides', $all, $request->user()->id);
        AuditLogger::record('appearance.theme_reset', null, ['theme' => $theme]);

        return redirect()->route('admin.appearance')->with('success', 'Theme reset to its original design.');
    }

    public function theme(Request $request)
    {
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(Appearance::themes()))]]);
        Setting::put('appearance.theme', $data['theme'], $request->user()->id);
        AuditLogger::record('appearance.theme', null, $data);

        return back()->with('success', 'Theme changed to '.Appearance::themes()[$data['theme']]['name'].'.');
    }

    public function sections(Request $request)
    {
        $defs = config('themes.sections');
        $data = $request->validate([
            'sections' => ['required', 'array', 'max:'.count($defs)],
            'sections.*.key' => ['required', Rule::in(array_keys($defs))],
            'sections.*.variant' => ['required', 'string', 'max:20'],
            'sections.*.visible' => ['nullable'],
        ]);
        $rows = collect($data['sections'])->unique('key')->map(fn ($r) => [
            'key' => $r['key'],
            'visible' => filter_var($r['visible'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'variant' => isset($defs[$r['key']]['variants'][$r['variant']]) ? $r['variant'] : array_key_first($defs[$r['key']]['variants']),
        ])->values()->all();
        Setting::put('appearance.sections', $rows, $request->user()->id);
        AuditLogger::record('appearance.sections', null, ['order' => array_column($rows, 'key')]);

        return back()->with('success', 'Homepage layout saved.');
    }

    public function reset(Request $request)
    {
        Setting::put('appearance.sections', [], $request->user()->id);

        return back()->with('success', 'Homepage layout reset to the default.');
    }
}
