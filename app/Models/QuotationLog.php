<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationLog extends Model
{
    protected $fillable = [
        'quotation_id',
        'user_id',
        'event',
        'data',
        'file_path',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
