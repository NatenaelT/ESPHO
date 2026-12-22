<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;

/** The chosen site theme and the order, visibility and layout of homepage sections. */
class Appearance
{
    public static function themes(): array
    {
        $themes = config('themes.themes');
        $overrides = self::overrides();
        foreach ($overrides as $key => $ov) {
            if (isset($themes[$key]) && is_array($ov)) {
                $themes[$key] = self::applyOverride($themes[$key], $ov);
            }
        }

        return $themes;
    }

    /** Per-theme customisations set by an administrator (colours, fonts, corners). */
    public static function overrides(): array
    {
        $saved = Setting::get('appearance.theme_overrides', []);

        return is_array($saved) ? $saved : [];
    }

    public static function override(string $key): array
    {
        $ov = self::overrides()[$key] ?? [];

        return is_array($ov) ? $ov : [];
    }

    /**
     * Fold an administrator's edits into a theme. Every value is a validated hex
     * colour or a known font/corner key, so the CSS it produces is always safe.
     */
    private static function applyOverride(array $theme, array $ov): array
    {
        $fonts = config('themes.fonts');
        $radius = config('themes.radius');
        if (! empty($ov['brand_hex'])) {
            $theme['brand'] = self::ramp($ov['brand_hex']);
        }
        if (! empty($ov['accent_hex'])) {
            $theme['accent'] = self::accentRamp($ov['accent_hex']);
        }
        if (! empty($ov['font']) && isset($fonts[$ov['font']])) {
            $theme['font'] = $fonts[$ov['font']];
        }
        if (! empty($ov['heading_font']) && isset($fonts[$ov['heading_font']])) {
            $theme['heading_font'] = $fonts[$ov['heading_font']];
        }
        if (! empty($ov['radius']) && isset($radius[$ov['radius']])) {
            $theme['radius'] = $radius[$ov['radius']];
        }
        if (! empty($ov['page_bg']) && preg_match('/^#[0-9a-f]{6}$/i', $ov['page_bg'])) {
            $theme['page_bg'] = $ov['page_bg'];
        }

        return $theme;
    }

    /** Build an 11-step colour scale (50…950) from a single base colour (the 600 step). */
    public static function ramp(string $hex): array
    {
        [$r, $g, $b] = self::rgb($hex);
        $white = fn (float $f) => self::hex(self::mix([$r, $g, $b], [255, 255, 255], $f));
        $black = fn (float $f) => self::hex(self::mix([$r, $g, $b], [0, 0, 0], $f));

        return [
            $white(0.95), $white(0.89), $white(0.78), $white(0.62), $white(0.40), $white(0.18),
            self::hex([$r, $g, $b]), $black(0.12), $black(0.26), $black(0.42), $black(0.60),
        ];
    }

    /** Accent scale uses only 50, 100, 500, 600, 700 (base is the 500 step). */
    public static function accentRamp(string $hex): array
    {
        [$r, $g, $b] = self::rgb($hex);

        return [
            self::hex(self::mix([$r, $g, $b], [255, 255, 255], 0.92)),
            self::hex(self::mix([$r, $g, $b], [255, 255, 255], 0.82)),
            self::hex([$r, $g, $b]),
            self::hex(self::mix([$r, $g, $b], [0, 0, 0], 0.14)),
            self::hex(self::mix([$r, $g, $b], [0, 0, 0], 0.30)),
        ];
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function mix(array $a, array $b, float $f): array
    {
        return [
            (int) round($a[0] + ($b[0] - $a[0]) * $f),
            (int) round($a[1] + ($b[1] - $a[1]) * $f),
            (int) round($a[2] + ($b[2] - $a[2]) * $f),
        ];
    }

    private static function hex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', max(0, min(255, $rgb[0])), max(0, min(255, $rgb[1])), max(0, min(255, $rgb[2])));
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

    /** CSS variables for the active theme: config values and admin edits, each a validated hex colour or a known font/corner key. */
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
