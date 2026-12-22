<?php

/*
| Site themes. The administrator picks one under Admin > Website > Appearance.
| A theme swaps the brand and accent colour scales, fonts, corner rounding and
| page background through CSS variables, so every page (public, member and
| admin) follows it with no extra download. Fonts are system fonts: nothing is
| fetched from a font service, which keeps pages fast on slow networks.
*/

$palettes = [
    'blue' => ['#eef4ff', '#dbe7fe', '#bfd3fe', '#93b4fd', '#608bfa', '#3b66f5', '#2449e0', '#1c39c4', '#1d339b', '#1d2f7a', '#151e4a'],
    'cyan' => ['#ecfeff', '#cffafe', '#a5f3fc', '#67e8f9', '#22d3ee', '#06b6d4', '#0891b2', '#0e7490', '#155e75', '#164e63', '#083344'],
    'indigo' => ['#eef2ff', '#e0e7ff', '#c7d2fe', '#a5b4fc', '#818cf8', '#6366f1', '#4f46e5', '#4338ca', '#3730a3', '#312e81', '#1e1b4b'],
    'emerald' => ['#ecfdf5', '#d1fae5', '#a7f3d0', '#6ee7b7', '#34d399', '#10b981', '#059669', '#047857', '#065f46', '#064e3b', '#022c22'],
    'orange' => ['#fff7ed', '#ffedd5', '#fed7aa', '#fdba74', '#fb923c', '#f97316', '#ea580c', '#c2410c', '#9a3412', '#7c2d12', '#431407'],
    'rose' => ['#fff1f2', '#ffe4e6', '#fecdd3', '#fda4af', '#fb7185', '#f43f5e', '#e11d48', '#be123c', '#9f1239', '#881337', '#4c0519'],
    'slate' => ['#f8fafc', '#f1f5f9', '#e2e8f0', '#cbd5e1', '#94a3b8', '#64748b', '#475569', '#334155', '#1e293b', '#0f172a', '#020617'],
    'violet' => ['#f5f3ff', '#ede9fe', '#ddd6fe', '#c4b5fd', '#a78bfa', '#8b5cf6', '#7c3aed', '#6d28d9', '#5b21b6', '#4c1d95', '#2e1065'],
    'sky' => ['#f0f9ff', '#e0f2fe', '#bae6fd', '#7dd3fc', '#38bdf8', '#0ea5e9', '#0284c7', '#0369a1', '#075985', '#0c4a6e', '#082f49'],
];

// Accent scale: 50, 100, 500, 600, 700 (used for "Join", success and highlight colours).
$accents = [
    'leaf' => ['#f2fbe9', '#e2f6cf', '#6cb33f', '#529130', '#3f6f27'],
    'amber' => ['#fffbeb', '#fef3c7', '#f59e0b', '#d97706', '#b45309'],
    'lime' => ['#f7fee7', '#ecfccb', '#84cc16', '#65a30d', '#4d7c0f'],
    'teal' => ['#f0fdfa', '#ccfbf1', '#14b8a6', '#0d9488', '#0f766e'],
    'emerald' => ['#ecfdf5', '#d1fae5', '#10b981', '#059669', '#047857'],
    'sky' => ['#f0f9ff', '#e0f2fe', '#0ea5e9', '#0284c7', '#0369a1'],
    'fuchsia' => ['#fdf4ff', '#fae8ff', '#d946ef', '#c026d3', '#a21caf'],
    'coral' => ['#fff1f2', '#ffe4e6', '#fb7185', '#e11d48', '#be123c'],
];

$fonts = [
    'system' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans', 'Noto Sans Ethiopic', 'Nyala', 'Abyssinica SIL', sans-serif",
    'humanist' => "Seravek, 'Gill Sans Nova', Ubuntu, Calibri, 'DejaVu Sans', 'Noto Sans Ethiopic', 'Nyala', source-sans-pro, sans-serif",
    'serif' => "Charter, 'Bitstream Charter', 'Sitka Text', Cambria, Georgia, 'Noto Serif Ethiopic', 'Nyala', serif",
    'rounded' => "ui-rounded, 'SF Pro Rounded', 'Hiragino Maru Gothic ProN', Quicksand, Comfortaa, Manjari, 'Arial Rounded MT', 'Noto Sans Ethiopic', 'Nyala', sans-serif",
    'geometric' => "Avenir, Montserrat, Corbel, 'URW Gothic', 'Noto Sans Ethiopic', 'Nyala', source-sans-pro, sans-serif",
];

$radius = [
    'sharp' => ['0.25rem', '0.375rem', '0.5rem', '0.75rem'],
    'standard' => ['0.5rem', '0.75rem', '1rem', '1.5rem'],
    'soft' => ['0.75rem', '1rem', '1.5rem', '2rem'],
];

$t = fn (string $name, string $desc, string $brand, string $accent, string $body, string $heading, string $corners, string $page, string $mood) => [
    'name' => $name, 'description' => $desc, 'brand' => $palettes[$brand], 'accent' => $accents[$accent],
    'font' => $fonts[$body], 'heading_font' => $fonts[$heading], 'radius' => $radius[$corners], 'page_bg' => $page, 'mood' => $mood,
];

return [
    'default' => 'classic',

    // Exposed so the theme customiser can offer fonts and corner styles by name,
    // and so inline CSS only ever contains these known-safe stacks and values.
    'fonts' => $fonts,
    'radius' => $radius,
    'font_labels' => [
        'system' => 'System (default, fast)',
        'humanist' => 'Humanist (friendly)',
        'serif' => 'Serif (classic, formal)',
        'rounded' => 'Rounded (soft, welcoming)',
        'geometric' => 'Geometric (modern, clean)',
    ],
    'radius_labels' => [
        'sharp' => 'Sharp (small corners)',
        'standard' => 'Standard',
        'soft' => 'Soft (very rounded)',
    ],

    'themes' => [
        'classic' => $t('ESPHO Classic', 'The society\'s own blue and leaf green. Clear and trusted.', 'blue', 'leaf', 'system', 'system', 'standard', '#f8fafc', 'Trusted'),
        'clinical' => $t('Clinical Clean', 'Bright sky blue with fresh green, like a modern teaching hospital.', 'sky', 'emerald', 'humanist', 'humanist', 'standard', '#f7fbfe', 'Calm'),
        'royal' => $t('Royal Academy', 'Deep indigo with gold and classic serif headings. Academic and formal.', 'indigo', 'amber', 'system', 'serif', 'sharp', '#f8f8fc', 'Formal'),
        'ocean' => $t('Ocean Breeze', 'Cool cyan with warm amber highlights. Light and optimistic.', 'cyan', 'amber', 'humanist', 'geometric', 'soft', '#f5fbfc', 'Fresh'),
        'forest' => $t('Healing Forest', 'Emerald and lime green. Growth, hope and healing.', 'emerald', 'lime', 'humanist', 'humanist', 'standard', '#f6fbf8', 'Hopeful'),
        'sunrise' => $t('Warm Sunrise', 'Friendly orange with teal and rounded letters. Welcoming for families.', 'orange', 'teal', 'rounded', 'rounded', 'soft', '#fffaf5', 'Friendly'),
        'compassion' => $t('Compassion', 'Soft rose with emerald. Warm, caring and human.', 'rose', 'emerald', 'humanist', 'serif', 'soft', '#fffafa', 'Caring'),
        'graphite' => $t('Graphite Minimal', 'Neutral graphite with sky blue. Quiet, modern and content-first.', 'slate', 'sky', 'geometric', 'geometric', 'sharp', '#fafafa', 'Minimal'),
        'midnight' => $t('Midnight Violet', 'Rich violet with fuchsia. Bold and memorable for campaigns.', 'violet', 'fuchsia', 'geometric', 'geometric', 'soft', '#faf8ff', 'Bold'),
    ],

    /*
    | Homepage sections, in their default order, with the layouts the
    | administrator can choose for each.
    */
    'sections' => [
        'hero' => ['label' => 'Welcome banner', 'icon' => 'sparkles', 'variants' => ['split' => 'Text with photo', 'centered' => 'Centred headline', 'photo' => 'Full-width photo']],
        'actions' => ['label' => 'Quick actions', 'icon' => 'mouse-pointer-click', 'variants' => ['tiles' => 'Tiles', 'pills' => 'Compact buttons']],
        'stats' => ['label' => 'Key figures', 'icon' => 'chart-column', 'variants' => ['cards' => 'Cards', 'band' => 'Coloured band']],
        'about' => ['label' => 'Vision, mission and focus areas', 'icon' => 'target', 'variants' => ['cards' => 'Cards', 'minimal' => 'Simple list']],
        'news' => ['label' => 'News and events', 'icon' => 'newspaper', 'variants' => ['cards' => 'Cards', 'list' => 'Headlines list', 'magazine' => 'Magazine (one big story)']],
        'knowledge' => ['label' => 'Knowledge hub', 'icon' => 'book-open', 'variants' => ['dark' => 'Dark band', 'light' => 'Light cards']],
        'leadership' => ['label' => 'Leadership', 'icon' => 'users-round', 'variants' => ['row' => 'Portrait row', 'cards' => 'Cards with titles']],
        'gallery' => ['label' => 'Gallery', 'icon' => 'images', 'variants' => ['grid' => 'Even grid', 'mosaic' => 'Mosaic', 'slider' => 'Slider']],
        'partners' => ['label' => 'Partners', 'icon' => 'handshake', 'variants' => ['slider' => 'Moving slider', 'grid' => 'Logo grid']],
        'join' => ['label' => 'Join banner', 'icon' => 'badge-check', 'variants' => ['banner' => 'Bold banner', 'minimal' => 'Simple line']],
    ],
];
