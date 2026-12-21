<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['disk', 'path', 'original_name', 'mime', 'size_bytes', 'alt_text', 'consent_confirmed', 'uploaded_by'];

    protected $casts = ['consent_confirmed' => 'boolean'];

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
