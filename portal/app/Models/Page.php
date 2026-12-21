<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory, Publishable;

    public const SECTIONS = ['about' => 'About', 'membership' => 'Membership', 'programs' => 'Programs & partners', 'policies' => 'Contact & policies', 'general' => 'General'];

    protected $fillable = ['title', 'section', 'excerpt', 'body', 'sections', 'show_in_nav', 'nav_order'];

    protected $casts = ['sections' => 'array', 'show_in_nav' => 'boolean'];
}
