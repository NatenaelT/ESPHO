<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;

/** The chosen site theme and the order, visibility and layout of homepage sections. */
class Appearance
{
    public static function themes(): array
    {
        return config('themes.themes');
    }

    public static function themeKey(): string
    {
        $themes = self::themes();
        $preview = request()?->query('theme');
        if (is_string($preview) && isset($themes[$preview]) && auth()->check() && Gate::allows('site.design')) {
            return $preview;
        }
        $key = (string) Setting::get('appearance.theme', config('themes.default'));

        return isset($themes[$key]) ? $key : config('themes.default');
    }

    public static function theme(): array
    {
        return self::themes()[self::themeKey()];
    }

    /** CSS variables for the active theme. Values come from config only, never from user input. */
    public static function css(): string
    {
        $t = self::theme();
        $steps = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
        $vars = [];
        foreach ($t['brand'] as $i => $hex) {
            $vars[] = "--color-brand-{$steps[$i]}:{$hex}";
        }
        foreach ([50, 100, 500, 600, 700] as $i => $step) {
            $vars[] = "--color-leaf-{$step}:{$t['accent'][$i]}";
        }
        $vars[] = '--font-sans:'.$t['font'];
        $vars[] = '--font-heading:'.$t['heading_font'];
        foreach (['lg', 'xl', '2xl', '3xl'] as $i => $size) {
            $vars[] = "--radius-{$size}:{$t['radius'][$i]}";
        }
        $vars[] = '--page-bg:'.$t['page_bg'];

        return ':root{'.implode(';', $vars).'}';
    }

    public static function themeColor(): string
    {
        return self::theme()['brand'][10];
    }

    /** Homepage sections in display order: key => ['label', 'icon', 'variants', 'visible', 'variant']. */
    public static function sections(): array
    {
        $defaults = config('themes.sections');
        $saved = Setting::get('appearance.sections', []);
        $saved = is_array($saved) ? $saved : [];
        $out = [];
        foreach ($saved as $row) {
            $key = $row['key'] ?? null;
            if (! $key || ! isset($defaults[$key]) || isset($out[$key])) {
                continue;
            }
            $variant = isset($defaults[$key]['variants'][$row['variant'] ?? '']) ? $row['variant'] : array_key_first($defaults[$key]['variants']);
            $out[$key] = $defaults[$key] + ['visible' => (bool) ($row['visible'] ?? true), 'variant' => $variant];
        }
        foreach ($defaults as $key => $def) {
            $out[$key] ??= $def + ['visible' => true, 'variant' => array_key_first($def['variants'])];
        }

        return $out;
    }

    public static function variant(string $section): string
    {
        return self::sections()[$section]['variant'] ?? 'default';
    }
}
