<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationVersion extends Model
{
    protected $fillable = [
        'quotation_id',
        'version_no',
        'snapshot',
        'total',
        'margin_percent',
        'locked_at',
        'created_by',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'total' => 'decimal:2',
        'margin_percent' => 'decimal:2',
        'locked_at' => 'datetime',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }
}
