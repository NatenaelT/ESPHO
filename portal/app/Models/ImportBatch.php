<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = ['original_name', 'status', 'row_count', 'valid_count', 'conflict_count', 'imported_count', 'rows', 'uploaded_by', 'committed_by', 'committed_at'];

    protected $casts = ['rows' => 'array', 'committed_at' => 'datetime'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
