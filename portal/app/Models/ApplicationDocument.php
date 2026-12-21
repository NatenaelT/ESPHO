<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    protected $fillable = ['application_id', 'document_type', 'original_name', 'file_key', 'mime', 'size_bytes', 'sha256', 'scan_state'];

    protected $hidden = ['file_key'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
