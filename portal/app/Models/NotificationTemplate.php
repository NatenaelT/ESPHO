<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = ['key', 'name', 'subject', 'body', 'send_email', 'send_in_app'];

    protected $casts = ['send_email' => 'boolean', 'send_in_app' => 'boolean'];

    public function render(string $text, array $vars): string
    {
        return strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    }
}
