<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationVerification extends Model
{
    protected $fillable = [
        'quotation_id',
        'jenis',
        'status',
        'verified_by',
        'verified_at',
        'catatan',
        'file_path',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
