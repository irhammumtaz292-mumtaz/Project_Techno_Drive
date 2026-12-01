<?php

namespace App\Services;

use App\Models\NumberSequence;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class QuotationNumberService
{
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function nextNumber(?Carbon $date = null): string
    {
        $date ??= Carbon::now();
        $year = $date->year;
        $romanMonth = self::ROMAN_MONTHS[$date->month];
        $key = 'QT-' . $year;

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

        return sprintf('%03d/TD/QT/%s/%d', $next, $romanMonth, $year);
    }
}
