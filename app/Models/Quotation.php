<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quotation extends Model
{
    public const PERIHAL_OPTIONS = [
        'QTD' => 'Quotation',
        'LTD' => 'Letter',
        'BATD' => 'Berita Acara',
    ];

    protected $fillable = [
        'no_quotation',
        'perihal',
        'company_code',
        'initial_code',
        'tanggal_surat',
        'judul',
        'customer_name',
        'sales_id',
        'sales_name',
        'end_user_name',
        'keterangan',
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
        'tanggal_surat' => 'date',
        'valid_until' => 'date',
        'total' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function getPerihalLabelAttribute(): string
    {
        return self::PERIHAL_OPTIONS[$this->perihal] ?? (string) $this->perihal;
    }

    public function getDisplayTitleAttribute(): string
    {
        if (! empty($this->judul)) {
            return $this->judul;
        }

        return $this->customer_name
            ? "{$this->perihal_label} - {$this->customer_name}"
            : $this->perihal_label;
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id');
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

    public function logs(): HasMany
    {
        return $this->hasMany(QuotationLog::class)->latest('id');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }
}
