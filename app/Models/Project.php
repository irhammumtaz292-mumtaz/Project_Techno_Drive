<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    // Mengizinkan semua kolom diisi (Mass Assignment)
    protected $guarded = ['id'];

    protected $casts = [
        'nilai_pekerjaan' => 'decimal:2',
    ];

    // Relasi ke banyak Staff (Many to Many)
    public function staff()
    {
        return $this->belongsToMany(User::class, 'project_user');
    }

    // Relasi ke PIC (User yang menjadi penanggung jawab dari Techno Drive)
    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    // Relasi ke Final Report
    public function finalReports()
    {
        return $this->hasMany(FinalReport::class);
    }

    // Relasi ke Quotation sumber
    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function getKodeAttribute(): string
    {
        $noQuotation = (string) ($this->quotation?->no_quotation ?? '');
        if (preg_match('/\/(\d{4})-(\d+)$/', $noQuotation, $matches)) {
            return 'PRJ-' . $matches[1] . $matches[2];
        }

        return 'PRJ-' . ($this->created_at ?? now())->format('ym') . str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Cek apakah staff masih terikat proyek aktif (belum Completed) yang kontraknya bertumpukan.
     */
    public static function conflictingActiveContractForStaff(int $staffId, string $startDate, string $contractEndDate): ?self
    {
        return self::query()
            ->where('status_pekerjaan', '!=', 'Completed')
            ->whereHas('staff', fn ($q) => $q->where('users.id', $staffId))
            ->where(function ($q) use ($startDate, $contractEndDate) {
                $q->whereDate('tgl_mulai', '<=', $contractEndDate)
                    ->orWhereNull('tgl_mulai');
            })
            ->whereDate('tgl_jatuh_tempo_kontrak', '>=', $startDate)
            ->first();
    }
}