<?php

namespace App\Services;

/**
 * Generates sequential document numbers per year: BK-2026-0001, RC-2026-0001...
 *
 * Must be called inside a database transaction: lockForUpdate() only holds
 * its lock until the surrounding transaction ends.
 */
class DocumentNumber
{
    /**
     * @param class-string $model  Eloquent model that stores the number
     * @param string       $column column holding the number
     * @param string       $prefix document type letters, e.g. "BK"
     */
    public function next(string $model, string $column, string $prefix): string
    {
        $start = $prefix . '-' . now()->year . '-';

        // Lock the matching rows so two simultaneous requests cannot read the same "last" number
        $last = $model::where($column, 'like', $start . '%')
            ->lockForUpdate()
            ->orderByDesc($column)
            ->value($column);

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('%s%04d', $start, $next);
    }
}
