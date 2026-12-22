<?php

namespace App\Support;

/** Inline SVG icons (Lucide, ISC licence). Inline markup keeps pages light: no icon font, no extra request. */
class Icons
{
    private static ?array $set = null;

    public static function svg(string $name, string $class = 'h-5 w-5'): string
    {
        self::$set ??= require resource_path('icons/lucide.php');
        $inner = self::$set[$name] ?? self::$set['circle-help'];

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="'.e($class).'" aria-hidden="true" focusable="false">'.$inner.'</svg>';
    }

    /** name => inner SVG markup, for the icon picker. */
    public static function all(): array
    {
        self::$set ??= require resource_path('icons/lucide.php');

        return self::$set;
    }

    public static function has(string $name): bool
    {
        self::$set ??= require resource_path('icons/lucide.php');

        return isset(self::$set[$name]);
    }
}
