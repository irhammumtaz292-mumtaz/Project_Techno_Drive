<?php

namespace App\Services;

use App\Models\NumberSequence;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class QuotationNumberService
{
    /**
     * Generate nomor surat dengan format [PERIHAL]/[COMPANY]/[INITIAL]/[YYMM]-[NO].
     */
    public function nextNumber(
        string $perihal = 'QTD',
        string $company = 'TD',
        string $initial = 'TD',
        ?Carbon $date = null
    ): string {
        $date ??= Carbon::now();
        $perihalCode = $this->formatSegment($perihal, 'QTD');
        $companyCode = $this->formatSegment($company, 'TD');
        $initialCode = $this->formatSegment($initial, 'TD');
        $yymm = $date->format('ym');
        $key = "{$perihalCode}-{$yymm}";

        $next = DB::transaction(function () use ($key) {
            $sequence = NumberSequence::where('kunci', $key)->lockForUpdate()->first();

            if (! $sequence) {
                try {
                    $sequence = NumberSequence::create([
                        'kunci' => $key,
                        'last_number' => 0,
                    ]);
                } catch (QueryException) {
                    $sequence = NumberSequence::where('kunci', $key)->lockForUpdate()->firstOrFail();
                }
            }

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });

        return sprintf('%s/%s/%s/%s-%03d', $perihalCode, $companyCode, $initialCode, $yymm, $next);
    }

    /**
     * Perbarui segmen nomor surat pada draft yang belum dikunci,
     * mempertahankan nomor urut bila perihal dan YYMM tetap sama.
     */
    public function rebuildNumber(
        string $currentNumber,
        string $perihal,
        string $company,
        string $initial,
        ?Carbon $date = null
    ): string {
        $date ??= Carbon::now();
        $perihalCode = $this->formatSegment($perihal, 'QTD');
        $companyCode = $this->formatSegment($company, 'TD');
        $initialCode = $this->formatSegment($initial, 'TD');
        $yymm = $date->format('ym');

        if (preg_match('/^([A-Z0-9_-]+)\/[^\/]+\/[^\/]+\/(\d{4})-(\d+)$/', $currentNumber, $matches)) {
            if ($matches[1] === $perihalCode && $matches[2] === $yymm) {
                return sprintf('%s/%s/%s/%s-%s', $perihalCode, $companyCode, $initialCode, $yymm, $matches[3]);
            }
        }

        return $this->nextNumber($perihalCode, $companyCode, $initialCode, $date);
    }

    private function formatSegment(string $value, string $fallback): string
    {
        $cleaned = preg_replace('/[^A-Z0-9_-]+/', '', strtoupper(trim($value)));

        return $cleaned !== '' ? $cleaned : $fallback;
    }
}
