<?php

namespace App\Services;

use App\Models\DocumentSequence;

/**
 * Allocates gap-free, never-reused document numbers per year and sequence.
 * Must be called inside the DB transaction that stores the document so the
 * row lock is held until the number is committed.
 */
class DocumentNumberer
{
    /**
     * Display prefixes. The tax-invoice sequence is plain "YYYY-NNNNNN";
     * every other sequence is prefixed so document types can never collide.
     */
    private const PREFIXES = [
        'tax_invoice' => '',
        'business_invoice' => 'E-',
        'receipt' => 'R-',
        'credit_note' => 'C-',
        'sale_confirmation' => 'S-',
    ];

    /**
     * @return array{number: int, display: string}
     */
    public function next(string $sequence, int $year): array
    {
        $now = now();

        DocumentSequence::query()->insertOrIgnore([
            'year' => $year,
            'type' => $sequence,
            'last_number' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $row = DocumentSequence::query()
            ->where('year', $year)
            ->where('type', $sequence)
            ->lockForUpdate()
            ->firstOrFail();

        $row->last_number = (int) $row->last_number + 1;
        $row->save();

        return [
            'number' => $row->last_number,
            'display' => $this->display($sequence, $year, $row->last_number),
        ];
    }

    public function display(string $sequence, int $year, int $number): string
    {
        $prefix = self::PREFIXES[$sequence] ?? 'D-';

        return $prefix === ''
            ? sprintf('%d-%06d', $year, $number)
            : sprintf('%s%d-%05d', $prefix, $year, $number);
    }
}
