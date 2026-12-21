<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    use HasFactory, Publishable;

    public const TYPES = ['publication' => 'Publication', 'guideline' => 'Guideline', 'presentation' => 'Presentation', 'training' => 'Training material', 'document' => 'Society document'];

    protected $fillable = ['type', 'title', 'summary', 'body', 'authors', 'year', 'external_url', 'file_key', 'file_name', 'file_mime', 'file_size', 'tags', 'notified_at'];

    protected $casts = ['notified_at' => 'datetime'];

    protected $hidden = ['file_key'];
}
