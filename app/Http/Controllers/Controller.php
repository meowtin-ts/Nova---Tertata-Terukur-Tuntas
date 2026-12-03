<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /**
     * Resolve case-insensitive LIKE operator ("ilike" on PostgreSQL, "like" otherwise).
     */
    protected function likeOperator(): string
    {
        try {
            return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        } catch (\Throwable $e) {
            return 'like';
        }
    }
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

    /**
     * Render uniform Nova kebab (three-dot) dropdown actions for DataTables rows.
     *
     * Supported item keys: type (read|view|edit|delete), tag (button|a), href, target, class, id, title, i18n, attrs.
     */
    protected function renderActionButtons(array $buttons): string
    {
        if (empty($buttons)) {
            return '<span class="text-muted">-</span>';
        }

        $icons = [
            'read' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>',
            'view' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
            'edit' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>',
            'delete' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
        ];

        $kebabSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';

        $html = '<div class="dropdown nova-kebab-dropdown d-inline-block">';
        $html .= '<button type="button" class="btn btn-icon btn-sm nova-kebab-btn" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false" aria-label="Aksi" data-i18n-aria="common.actions">';
        $html .= $kebabSvg;
        $html .= '</button>';
        $html .= '<ul class="dropdown-menu dropdown-menu-end nova-kebab-menu">';

        foreach ($buttons as $btn) {
            $type = $btn['type'] ?? 'view';
            $tag = ($btn['tag'] ?? (!empty($btn['href']) ? 'a' : 'button')) === 'a' ? 'a' : 'button';
            $title = e($btn['title'] ?? ucfirst($type));
            $extraClass = trim((string) ($btn['class'] ?? ''));
            $dangerClass = $type === 'delete' ? 'nova-kebab-item--danger' : '';
            $classes = trim("dropdown-item nova-kebab-item nova-kebab-item--{$type} {$dangerClass} {$extraClass}");
            $iconSvg = $icons[$type] ?? $icons['view'];
            $dataIdAttr = isset($btn['id']) ? ' data-id="' . e((string) $btn['id']) . '"' : '';
            $i18nTextAttr = !empty($btn['i18n']) ? ' data-i18n="' . e($btn['i18n']) . '"' : '';

            $html .= '<li>';
            if ($tag === 'a') {
                $href = e((string) ($btn['href'] ?? '#'));
                $target = !empty($btn['target']) ? ' target="' . e((string) $btn['target']) . '" rel="noopener"' : '';
                $turboFalse = ($type === 'read' || !empty($btn['target'])) ? ' data-turbo="false"' : '';
                $html .= "<a href=\"{$href}\"{$target}{$turboFalse} class=\"{$classes}\"{$dataIdAttr} role=\"menuitem\">{$iconSvg}<span{$i18nTextAttr}>{$title}</span></a>";
            } else {
                $html .= "<button type=\"button\" class=\"{$classes}\"{$dataIdAttr} role=\"menuitem\">{$iconSvg}<span{$i18nTextAttr}>{$title}</span></button>";
            }
            $html .= '</li>';
        }

        $html .= '</ul></div>';
        return $html;
    }
}
