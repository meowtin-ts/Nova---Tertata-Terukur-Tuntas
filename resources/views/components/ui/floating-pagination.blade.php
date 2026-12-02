@props([
    'tableId' => '',
    'lengths' => [10, 25, 50, 100],
])

<div class="nova-table-footer" data-nova-pagination-for="{{ $tableId }}">
    <div class="nova-table-footer__meta">
        <label class="nova-table-length" for="novaLength_{{ $tableId }}">
            <span class="nova-table-length__label" data-i18n="common.rows_per_page">Baris</span>
            <select
                id="novaLength_{{ $tableId }}"
                class="nova-table-length__select"
                data-nova-page-length
                aria-label="Rows per page"
            >
                @foreach ($lengths as $len)
                    <option value="{{ $len }}">{{ $len }}</option>
                @endforeach
            </select>
        </label>
        <div class="nova-table-info" data-nova-page-info aria-live="polite"></div>
    </div>

    <nav class="nova-floating-pagination" aria-label="Pagination">
        <button
            type="button"
            class="nova-page-btn nova-page-btn--nav"
            data-nova-page-prev
            aria-label="Halaman sebelumnya"
            data-i18n-aria="common.prev_page"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </button>

        <div class="nova-page-numbers" data-nova-page-numbers></div>

        <button
            type="button"
            class="nova-page-btn nova-page-btn--nav"
            data-nova-page-next
            aria-label="Halaman berikutnya"
            data-i18n-aria="common.next_page"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
        </button>
    </nav>
</div>
