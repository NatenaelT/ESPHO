<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Support\Icons;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Menu editor: add, edit, reorder and remove links, and choose who sees each one. */
class MenuController extends Controller
{
    private function menuKey(Request $request): string
    {
        $m = (string) $request->input('menu', $request->query('menu', 'main'));
        abort_unless(isset(MenuItem::MENUS[$m]), 404);

        return $m;
    }

    public function index(Request $request)
    {
        $menu = $this->menuKey($request);
        $items = MenuItem::where('menu', $menu)->whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('admin.menus.index', [
            'menu' => $menu,
            'items' => $items,
            'customised' => MenuItem::where('menu', $menu)->exists(),
            'defaults' => Navigation::defaults($menu),
            'roles' => Role::pluck('name', 'slug'),
        ]);
    }

    /** Copy the built-in menu into the editor so it can be changed. */
    public function customise(Request $request)
    {
        $menu = $this->menuKey($request);
        if (! MenuItem::where('menu', $menu)->exists()) {
            self::materialise($menu);
            AuditLogger::record('menu.customised', null, ['menu' => $menu]);
        }

        return redirect()->route('admin.menus.index', ['menu' => $menu])->with('success', 'You can now edit this menu.');
    }

    public static function materialise(string $menu): void
    {
        DB::transaction(function () use ($menu) {
            foreach (Navigation::defaults($menu) as $i => $it) {
                $parent = MenuItem::create(['menu' => $menu, 'label' => $it['label'], 'icon' => $it['icon'], 'link' => $it['link'], 'hint' => $it['hint'], 'audience' => $it['audience'], 'sort_order' => ($i + 1) * 10]);
                foreach ($it['children'] as $j => $c) {
                    MenuItem::create(['menu' => $menu, 'parent_id' => $parent->id, 'label' => $c['label'], 'icon' => $c['icon'], 'link' => $c['link'], 'hint' => $c['hint'], 'audience' => $c['audience'], 'sort_order' => ($j + 1) * 10]);
                }
            }
        });
        Navigation::forget();
    }

    public function create(Request $request)
    {
        $menu = $this->menuKey($request);

        return $this->form(new MenuItem(['menu' => $menu, 'audience' => 'everyone', 'is_visible' => true, 'parent_id' => $request->integer('parent') ?: null]));
    }

    public function edit(MenuItem $item)
    {
        return $this->form($item);
    }

    private function form(MenuItem $item)
    {
        return view('admin.menus.form', [
            'item' => $item,
            'parents' => MenuItem::MENUS[$item->menu]['nested'] ? MenuItem::where('menu', $item->menu)->whereNull('parent_id')->where('id', '!=', $item->id ?? 0)->orderBy('sort_order')->pluck('label', 'id')->all() : [],
            'destinations' => MenuItem::destinations(),
            'roles' => Role::orderBy('name')->pluck('name', 'slug')->all(),
            'icons' => Icons::all(),
        ]);
    }

    private function validated(Request $request, ?MenuItem $item = null): array
    {
        $request->merge(['is_visible' => $request->boolean('is_visible'), 'new_tab' => $request->boolean('new_tab')]);
        $data = $request->validate([
            'menu' => ['required', Rule::in(array_keys(MenuItem::MENUS))],
            'parent_id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->whereNull('parent_id')],
            'label' => ['required', 'string', 'max:120'],
            'link_choice' => ['nullable', 'string', 'max:200'],
            'custom_link' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:40', function ($a, $v, $fail) {
                if ($v && ! Icons::has($v)) {
                    $fail('Choose an icon from the list.');
                }
            }],
            'hint' => ['nullable', 'string', 'max:190'],
            'audience' => ['required', Rule::in(array_keys(MenuItem::AUDIENCES))],
            'roles' => ['nullable', 'array'], 'roles.*' => ['string', 'exists:roles,slug'],
            'is_visible' => ['boolean'], 'new_tab' => ['boolean'],
        ]);
        $link = $data['link_choice'] === 'custom' ? trim((string) $data['custom_link']) : ($data['link_choice'] ?: null);
        if ($link !== null && MenuItem::resolve($link) === null) {
            throw ValidationException::withMessages(['custom_link' => 'Use a full address starting with https://, a site path starting with /, or pick a page from the list.']);
        }
        if (! empty($data['parent_id']) && $item && $item->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'This link has its own sub-links, so it must stay at the top level.']);
        }
        if ($link === null && empty($data['parent_id']) && ! ($item && $item->children()->exists()) && ! MenuItem::MENUS[$data['menu']]['nested']) {
            throw ValidationException::withMessages(['link_choice' => 'Choose where this link goes.']);
        }

        return [
            'menu' => $data['menu'], 'parent_id' => $data['parent_id'] ?? null, 'label' => $data['label'], 'link' => $link,
            'icon' => $data['icon'] ?: null, 'hint' => $data['hint'] ?? null, 'audience' => $data['audience'],
            'roles' => $data['audience'] === 'roles' ? array_values($data['roles'] ?? []) : null,
            'is_visible' => $data['is_visible'], 'new_tab' => $data['new_tab'],
        ];
    }

    public function store(Request $request)
    {
        $menu = $this->menuKey($request);
        if (! MenuItem::where('menu', $menu)->exists()) {
            self::materialise($menu);
        }
        $data = $this->validated($request);
        $data['sort_order'] = (int) MenuItem::where('menu', $data['menu'])->where('parent_id', $data['parent_id'])->max('sort_order') + 10;
        $item = MenuItem::create($data);
        Navigation::forget();
        AuditLogger::record('menu.item_created', $item, ['label' => $item->label, 'menu' => $item->menu]);

        return redirect()->route('admin.menus.index', ['menu' => $item->menu])->with('success', 'Link added.');
    }

    public function update(Request $request, MenuItem $item)
    {
        $item->fill($this->validated($request, $item));
        $diff = AuditLogger::diff($item);
        $item->save();
        Navigation::forget();
        AuditLogger::record('menu.item_updated', $item, $diff);

        return redirect()->route('admin.menus.index', ['menu' => $item->menu])->with('success', 'Link saved.');
    }

    public function move(Request $request, MenuItem $item)
    {
        $dir = $request->validate(['dir' => ['required', 'in:up,down']])['dir'];
        $siblings = MenuItem::where('menu', $item->menu)->where('parent_id', $item->parent_id)->orderBy('sort_order')->orderBy('id')->get()->values();
        $idx = $siblings->search(fn ($s) => $s->id === $item->id);
        $swap = $dir === 'up' ? $idx - 1 : $idx + 1;
        if ($swap >= 0 && $swap < $siblings->count()) {
            $order = $siblings->pluck('id')->all();
            [$order[$idx], $order[$swap]] = [$order[$swap], $order[$idx]];
            foreach ($order as $i => $id) {
                MenuItem::whereKey($id)->update(['sort_order' => ($i + 1) * 10]);
            }
            Navigation::forget();
        }

        return back();
    }

    /** Quick show/hide from the list, without opening the edit form. */
    public function toggle(MenuItem $item)
    {
        $item->update(['is_visible' => ! $item->is_visible]);
        Navigation::forget();
        AuditLogger::record('menu.item_visibility', $item, ['is_visible' => $item->is_visible]);

        return back()->with('success', $item->is_visible ? '“'.$item->label.'” is now shown.' : '“'.$item->label.'” is now hidden.');
    }

    public function destroy(MenuItem $item)
    {
        $menu = $item->menu;
        AuditLogger::record('menu.item_deleted', $item, ['label' => $item->label]);
        $item->delete();
        Navigation::forget();

        return redirect()->route('admin.menus.index', ['menu' => $menu])->with('success', 'Link removed.');
    }

    public function reset(Request $request)
    {
        $menu = $this->menuKey($request);
        MenuItem::where('menu', $menu)->whereNotNull('parent_id')->delete();
        MenuItem::where('menu', $menu)->delete();
        Navigation::forget();
        AuditLogger::record('menu.reset', null, ['menu' => $menu]);

        return redirect()->route('admin.menus.index', ['menu' => $menu])->with('success', 'Menu reset to the built-in default.');
    }
}
