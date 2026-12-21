<?php

namespace App\Support;

/** Public site menu: every item and sub-item has an icon. */
class Navigation
{
    public static function public(): array
    {
        $is = fn (string ...$patterns) => request()->routeIs(...$patterns);
        $page = fn (string $slug) => request()->routeIs('page') && request()->route('slug') === $slug;

        return [
            ['label' => 'Home', 'icon' => 'house', 'url' => route('home'), 'active' => $is('home')],
            ['label' => 'About', 'icon' => 'info', 'active' => $is('about', 'leadership', 'programs') || request()->is('p/*') && ! request()->is('p/how-to-apply', 'p/renewal', 'p/privacy', 'p/terms', 'p/refund-policy', 'p/accessibility'), 'children' => [
                ['label' => 'About ESPHO', 'icon' => 'info', 'url' => route('about'), 'active' => $is('about'), 'hint' => 'Who we are and why we exist'],
                ['label' => 'Vision & mission', 'icon' => 'target', 'url' => route('page', 'mission'), 'active' => $page('mission') || $page('vision'), 'hint' => 'What we work towards'],
                ['label' => 'Strategic focus areas', 'icon' => 'list-checks', 'url' => route('page', 'objectives'), 'active' => $page('objectives'), 'hint' => 'Our four core priorities'],
                ['label' => 'Leadership', 'icon' => 'users-round', 'url' => route('leadership'), 'active' => $is('leadership'), 'hint' => 'Executive committee'],
                ['label' => 'Programs', 'icon' => 'graduation-cap', 'url' => route('programs'), 'active' => $is('programs'), 'hint' => 'Fellowship, guidelines, national plan'],
                ['label' => 'Stakeholders', 'icon' => 'handshake', 'url' => route('page', 'stakeholders'), 'active' => $page('stakeholders'), 'hint' => 'Who we work with'],
                ['label' => 'Our story', 'icon' => 'history', 'url' => route('page', 'history'), 'active' => $page('history'), 'hint' => 'From inauguration to today'],
            ]],
            ['label' => 'Membership', 'icon' => 'id-card', 'active' => $is('membership') || request()->is('p/how-to-apply', 'p/renewal'), 'children' => [
                ['label' => 'Membership categories', 'icon' => 'badge-check', 'url' => route('membership'), 'active' => $is('membership'), 'hint' => 'Professionals, organizations, supporters'],
                ['label' => 'How to apply', 'icon' => 'clipboard-list', 'url' => route('page', 'how-to-apply'), 'active' => $page('how-to-apply'), 'hint' => 'Six steps, about ten minutes'],
                ['label' => 'Renew & pay dues', 'icon' => 'credit-card', 'url' => auth()->check() ? route('member.invoices.index') : route('login'), 'active' => false, 'hint' => 'telebirr, CBE Birr, cards'],
                ['label' => 'Join now', 'icon' => 'user-plus', 'url' => auth()->check() ? route('member.application.edit') : route('register'), 'active' => false, 'hint' => 'Create your account'],
            ]],
            ['label' => 'Knowledge hub', 'icon' => 'book-open', 'active' => $is('knowledge.*', 'resources.*'), 'children' => [
                ['label' => 'Member research & publications', 'icon' => 'microscope', 'url' => route('knowledge.index'), 'active' => $is('knowledge.*'), 'hint' => 'Publications, research, grants'],
                ['label' => 'Guidelines & resources', 'icon' => 'library', 'url' => route('resources.index'), 'active' => $is('resources.*'), 'hint' => 'Protocols, documents, training'],
                ['label' => 'Share your work', 'icon' => 'file-up', 'url' => auth()->check() ? route('member.contributions.create') : route('login'), 'active' => false, 'hint' => 'Submit a paper, study or grant'],
            ]],
            ['label' => 'News & events', 'icon' => 'newspaper', 'active' => $is('news.*', 'events.*', 'gallery'), 'children' => [
                ['label' => 'News', 'icon' => 'newspaper', 'url' => route('news.index'), 'active' => $is('news.*'), 'hint' => 'Updates and announcements'],
                ['label' => 'Events', 'icon' => 'calendar-days', 'url' => route('events.index'), 'active' => $is('events.*'), 'hint' => 'Conferences, workshops, webinars'],
                ['label' => 'Gallery', 'icon' => 'images', 'url' => route('gallery'), 'active' => $is('gallery'), 'hint' => 'Moments of hope and progress'],
            ]],
            ['label' => 'Contact', 'icon' => 'phone', 'url' => route('contact'), 'active' => $is('contact')],
        ];
    }

    /** Bottom bar on phones: the four things busy clinicians use most. */
    public static function tabs(): array
    {
        $is = fn (string ...$p) => request()->routeIs(...$p);

        return [
            ['Home', 'house', route('home'), $is('home')],
            ['Hub', 'book-open', route('knowledge.index'), $is('knowledge.*', 'resources.*')],
            ['Events', 'calendar-days', route('events.index'), $is('events.*')],
            [auth()->check() ? 'Account' : 'Sign in', auth()->check() ? 'user-round' : 'log-in', auth()->check() ? route('member.dashboard') : route('login'), $is('member.*', 'login')],
        ];
    }
}
