<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Apply a single date or date-range ("YYYY-MM-DD to YYYY-MM-DD") filter.
     */
    protected function applyDateRangeFilter(Builder $query, string $column, ?string $dateRange, bool $useDateFunction = true): void
    {
        $raw = trim((string) $dateRange);
        if ($raw === '') {
            return;
        }

        $parts = preg_split('/\s+to\s+/i', $raw);
        $start = trim($parts[0] ?? '');
        $end = trim($parts[1] ?? $start);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return;
        }

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        if ($useDateFunction) {
            $query->whereDate($column, '>=', $start)
                  ->whereDate($column, '<=', $end);
        } else {
            $query->whereBetween($column, [$start, $end]);
        }
    }

    /**
     * Resolve sort direction ('asc' for Lama -> Baru, 'desc' for Baru -> Lama).
     */
    protected function resolveSortDir(Request $request, string $key = 'sort_dir', string $default = 'asc'): string
    {
        $dir = strtolower((string) $request->input($key, $default));
        return $dir === 'desc' ? 'desc' : 'asc';
    }

    /**
     * Resolve unified search keyword from custom search_query or DataTables search[value].
     */
    protected function resolveSearchQuery(Request $request): string
    {
        $custom = trim((string) $request->input('search_query', ''));
        if ($custom !== '') {
            return $custom;
        }

        return trim((string) $request->input('search.value', ''));
    }
}
