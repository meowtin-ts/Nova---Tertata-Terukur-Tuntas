@props([
    'searchId' => 'novaSearchInput',
    'searchValue' => '',
    'searchPlaceholder' => 'Cari data...',
    'sortId' => 'novaSortBtn',
    'sortDir' => 'asc',
    'resetId' => 'novaResetFilterBtn',
])

<div {{ $attributes->merge(['class' => 'nova-toolbar']) }}>
    <x-ui.search-bar
        :id="$searchId"
        :value="$searchValue"
        :placeholder="$searchPlaceholder"
    />

    @if (isset($filters) && trim($filters) !== '')
        <div class="nova-filter-group">
            {{ $filters }}
        </div>
    @endif

    <div class="nova-toolbar-actions">
        <x-ui.sort-button :id="$sortId" :dir="$sortDir" />

        <button
            type="button"
            id="{{ $resetId }}"
            class="btn btn-light btn-sm nova-reset-btn"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                <path d="M3 3v5h5"/>
            </svg>
            Reset Filter
        </button>
    </div>
</div>
