<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    private const PREFIX = ['incoming' => 'ВХ', 'outgoing' => 'ИСХ', 'internal' => 'ВН'];

    /** Атомарный счётчик одним запросом (без блокировки таблицы документов): ВХ-2026/000123 */
    public function next(string $direction, ?int $year = null): string
    {
        $year ??= (int) now()->year;
        $row = DB::selectOne(
            'INSERT INTO document_counters (direction, year, value) VALUES (?, ?, 1)
             ON CONFLICT (direction, year) DO UPDATE SET value = document_counters.value + 1
             RETURNING value',
            [$direction, $year],
        );

        return sprintf('%s-%d/%06d', self::PREFIX[$direction] ?? 'ДОК', $year, $row->value);
    }
}
