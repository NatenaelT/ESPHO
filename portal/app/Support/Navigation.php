<?php

namespace App\Support;

use App\Models\MenuItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Site menus. Administrators edit them under Admin > Website > Menus, including
 * who sees each link (everyone, visitors, members, staff or chosen roles).
 * Until a menu has been edited, the built-in defaults below are used.
 */
class Navigation
{
    public static function defaults(string $menu): array
    {
        $i = fn (string $label, string $icon, ?string $link, ?string $hint = null, array $children = [], string $audience = 'everyone') => compact('label', 'icon', 'link', 'hint', 'children', 'audience');

        return match ($menu) {
            'main' => [
                $i('Home', 'house', 'route:home'),
                $i('About', 'info', null, null, [
                    $i('About ESPHO', 'info', 'route:about', 'Who we are and why we exist'),
                    $i('Vision & mission', 'target', 'page:mission', 'What we work towards'),
                    $i('Strategic focus areas', 'list-checks', 'page:objectives', 'Our four core priorities'),
                    $i('Leadership', 'users-round', 'route:leadership', 'Executive committee'),
                    $i('Programs', 'graduation-cap', 'route:programs', 'Fellowship, guidelines, national plan'),
                    $i('Stakeholders', 'handshake', 'page:stakeholders', 'Who we work with'),
                    $i('Our story', 'history', 'page:history', 'From inauguration to today'),
                ]),
                $i('Membership', 'id-card', null, null, [
                    $i('Membership categories', 'badge-check', 'route:membership', 'Professionals, organizations, supporters'),
                    $i('How to apply', 'clipboard-list', 'page:how-to-apply', 'Six steps, about ten minutes'),
                    $i('Renew & pay dues', 'credit-card', 'smart:pay', 'telebirr, CBE Birr, cards'),
                    $i('Join now', 'user-plus', 'smart:join', 'Create your account'),
                ]),
                $i('Knowledge hub', 'book-open', null, null, [
                    $i('Member research & publications', 'microscope', 'route:knowledge.index', 'Publications, research, grants'),
                    $i('Guidelines & resources', 'library', 'route:resources.index', 'Protocols, documents, training'),
                    $i('Share your work', 'file-up', 'smart:share', 'Submit a paper, study or grant'),
                ]),
                $i('News & events', 'newspaper', null, null, [
                    $i('News', 'newspaper', 'route:news.index', 'Updates and announcements'),
                    $i('Events', 'calendar-days', 'route:events.index', 'Conferences, workshops, webinars'),
                    $i('Gallery', 'images', 'route:gallery', 'Moments of hope and progress'),
                ]),
                $i('Help', 'life-buoy', null, null, [
                    $i('Help centre', 'circle-help', 'route:help.index', 'Guides and answers to common questions'),
                    $i('Contact support', 'messages-square', 'route:help.ticket', 'We reply within two working days'),
                    $i('Contact us', 'phone', 'route:contact', 'Email, phone and office address'),
                ]),
            ],
            'footer' => [
                $i('Become a member', 'user-plus', 'route:membership'),
                $i('Knowledge hub', 'book-open', 'route:knowledge.index'),
                $i('Events', 'calendar-days', 'route:events.index'),
                $i('Leadership', 'users-round', 'route:leadership'),
                $i('Gallery', 'images', 'route:gallery'),
                $i('Help centre', 'life-buoy', 'route:help.index'),
            ],
            'legal' => [
                $i('Privacy', 'shield', 'page:privacy'),
                $i('Terms', 'file-text', 'page:terms'),
                $i('Payments & refunds', 'receipt', 'page:refund-policy'),
                $i('Accessibility', 'accessibility', 'page:accessibility'),
            ],
            'member' => [
                $i('Dashboard', 'layout-dashboard', 'route:member.dashboard'),
                $i('Application', 'clipboard-list', 'route:member.application.edit'),
                $i('My research', 'microscope', 'route:member.contributions.index'),
                $i('My events', 'calendar-check', 'route:member.events'),
                $i('Invoices & receipts', 'receipt', 'route:member.invoices.index'),
                $i('Profile', 'user-round', 'route:member.profile.edit'),
                $i('Directory', 'users', 'route:member.directory', null, [], 'active_members'),
                $i('Notifications', 'bell', 'route:member.notifications'),
                $i('Devices & sign-ins', 'monitor-smartphone', 'route:member.sessions'),
                $i('Help & support', 'life-buoy', 'route:member.support'),
                $i('Privacy', 'shield', 'route:member.privacy'),
            ],
            default => [],
        };
    }

    /** All saved menu rows (cached), or null when the menu has never been edited. */
    private static function saved(string $menu): ?array
    {
        $all = Cache::remember('menus:all', 600, function () {
            try {
                return Schema::hasTable('menu_items') ? MenuItem::orderBy('sort_order')->orderBy('id')->get()->toArray() : [];
            } catch (\Throwable) {
                return [];
            }
        });
        $rows = array_values(array_filter($all, fn ($r) => $r['menu'] === $menu));

        return $rows ? $rows : null;
    }

    public static function forget(): void
    {
        Cache::forget('menus:all');
    }

    /** Menu tree for the current visitor: label, icon, url, hint, active, new_tab, children. */
    public static function menu(string $menu): array
    {
        $user = auth()->user();
        $rows = self::saved($menu);

        if ($rows === null) {
            $tree = self::defaults($menu);
            $build = function (array $items) use (&$build, $user) {
                $out = [];
                foreach ($items as $it) {
                    $m = new MenuItem(['audience' => $it['audience'], 'is_visible' => true]);
                    if (! $m->visibleTo($user)) {
                        continue;
                    }
                    $out[] = self::node($it['label'], $it['icon'], $it['link'], $it['hint'], false, $build($it['children']));
                }

                return $out;
            };

            return self::prune($build($tree));
        }

        $byParent = [];
        foreach ($rows as $r) {
            $byParent[$r['parent_id'] ?? 0][] = $r;
        }
        $build = function (int $parent) use (&$build, $byParent, $user) {
            $out = [];
            foreach ($byParent[$parent] ?? [] as $r) {
                $m = (new MenuItem)->forceFill(['audience' => $r['audience'], 'roles' => $r['roles'], 'is_visible' => $r['is_visible']]);
                if (! $m->visibleTo($user)) {
                    continue;
                }
                $out[] = self::node($r['label'], $r['icon'] ?: 'circle', $r['link'], $r['hint'], (bool) $r['new_tab'], $build((int) $r['id']));
            }

            return $out;
        };

        return self::prune($build(0));
    }

    private static function node(string $label, string $icon, ?string $link, ?string $hint, bool $newTab, array $children): array
    {
        $url = MenuItem::resolve($link);
        // Smart links (Join, Pay dues, Share research…) send guests to sign in; that mustn't light up the menu.
        $active = $url && ! str_starts_with((string) $link, 'smart:') ? self::isActive($url) : false;
        if (collect($children)->contains('active', true)) {
            $active = true;
        }

        return ['label' => $label, 'icon' => $icon, 'url' => $url ?? ($children[0]['url'] ?? '#'), 'hint' => $hint, 'active' => $active, 'new_tab' => $newTab, 'children' => $children];
    }

    /** Drop dropdown headings whose links are all hidden for this visitor. */
    private static function prune(array $items): array
    {
        return array_values(array_filter($items, fn ($i) => $i['url'] !== '#' || $i['children']));
    }

    private static function isActive(string $url): bool
    {
        $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && $host !== request()->getHost()) {
            return false;
        }
        $current = '/'.trim(request()->path(), '/');
        if (in_array($path, ['/', '/account', '/admin'], true)) {
            return $current === $path;
        }

        return $current === $path || str_starts_with($current, $path.'/');
    }

    public static function public(): array
    {
        return self::menu('main');
    }

    /** Bottom bar on phones: the four things busy clinicians use most. */
    public static function tabs(): array
    {
        $is = fn (string ...$p) => request()->routeIs(...$p);

        return [
            ['Home', 'house', route('home'), $is('home')],
            ['Hub', 'book-open', route('knowledge.index'), $is('knowledge.*', 'resources.*')],
            ['Events', 'calendar-days', route('events.index'), $is('events.*')],
            ['Help', 'life-buoy', route('help.index'), $is('help.*')],
            [auth()->check() ? 'Account' : 'Sign in', auth()->check() ? 'user-round' : 'log-in', auth()->check() ? route('member.dashboard') : route('login'), $is('member.*', 'login')],
        ];
    }
}
