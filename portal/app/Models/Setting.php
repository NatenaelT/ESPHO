<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'version', 'updated_by'];

    protected $casts = ['value' => 'array'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::remember('setting:'.$key, 300, fn () => static::where('key', $key)->first()?->value);

        return $value === null ? $default : ($value['v'] ?? $default);
    }

    public static function put(string $key, mixed $value, ?int $userId = null): void
    {
        $row = static::firstOrNew(['key' => $key]);
        $row->version = $row->exists ? $row->version + 1 : 1;
        $row->value = ['v' => $value];
        $row->updated_by = $userId;
        $row->save();
        Cache::forget('setting:'.$key);
    }
}
