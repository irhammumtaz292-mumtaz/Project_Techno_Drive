<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quotation extends Model
{
    protected $fillable = [
        'no_quotation',
        'judul',
        'customer_id',
        'end_user_id',
        'status',
        'valid_until',
        'total',
        'lost_reason',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'status' => QuotationStatus::class,
        'valid_until' => 'date',
        'total' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function endUser(): BelongsTo
    {
        return $this->belongsTo(EndUser::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(QuotationVersion::class)->orderByDesc('version_no');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(QuotationVersion::class)->ofMany('version_no', 'max');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(QuotationVerification::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(QuotationLog::class)->latest('id');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function allVerified(): bool
    {
        return $this->verifications()
            ->whereIn('jenis', ['alat', 'biaya', 'pembayaran'])
            ->where('status', 'verified')
            ->count() === 3;
    }

    public function verificationFor(string $jenis): ?QuotationVerification
    {
        return $this->verifications->firstWhere('jenis', $jenis);
    }
}
