@props([
    'searchId' => 'novaSearchInput',
    'searchValue' => '',
    'searchPlaceholder' => 'Cari data...',
    'searchPlaceholderI18n' => null,
    'sortId' => 'novaSortBtn',
    'sortDir' => 'asc',
    'resetId' => 'novaResetFilterBtn',
    'filters' => [],
])

@php
    $filterList = is_array($filters) ? $filters : [];
    $filterCount = count($filterList);
@endphp

<div {{ $attributes->merge(['class' => 'nova-toolbar']) }}>
    <div class="nova-filterbar__search-row">
        <x-ui.search-bar
            :id="$searchId"
            :value="$searchValue"
            :placeholder="$searchPlaceholder"
            :placeholder-i18n="$searchPlaceholderI18n"
        />
    </div>

    <div class="nova-filterbar__controls-row">
        @if ($filterCount > 0)
            <div class="nova-filterbar__filters" style="--nova-filter-cols: {{ $filterCount }};">
                @foreach ($filterList as $filter)
                    @php
                        $fType = $filter['type'] ?? 'select';
                        $fId = $filter['id'] ?? null;
                        $fName = $filter['name'] ?? '';
                        $fPlaceholder = $filter['placeholder'] ?? 'Semua';
                        $fPlaceholderI18n = $filter['placeholderI18n'] ?? null;
                        $fSearchPlaceholder = $filter['searchPlaceholder'] ?? 'Cari opsi...';
                        $fSearchPlaceholderI18n = $filter['searchPlaceholderI18n'] ?? 'common.search_option';
                        $fValue = $filter['value'] ?? '';
                        $fOptions = $filter['options'] ?? [];
                    @endphp

                    <div class="nova-filterbar__item">
                        @if ($fType === 'date-range' || $fType === 'date')
                            <x-ui.date-picker
                                :id="$fId"
                                :name="$fName"
                                :mode="$fType === 'date-range' ? 'range' : 'single'"
                                size="sm"
                                :value="$fValue"
                                :placeholder="$fPlaceholder"
                                :placeholder-i18n="$fPlaceholderI18n"
                            />
                        @else
                            <x-ui.searchable-select
                                :id="$fId"
                                :name="$fName"
                                :placeholder="$fPlaceholder"
                                :placeholder-i18n="$fPlaceholderI18n"
                                :search-placeholder="$fSearchPlaceholder"
                                :search-placeholder-i18n="$fSearchPlaceholderI18n"
                                size="sm"
                            >
                                <option value="" @if($fPlaceholderI18n) data-i18n="{{ $fPlaceholderI18n }}" @endif>{{ $fPlaceholder }}</option>
                                @foreach ($fOptions as $opt)
                                    @php
                                        $optVal = (string) ($opt['value'] ?? '');
                                        $optLabel = $opt['label'] ?? $optVal;
                                        $optI18n = $opt['i18n'] ?? null;
                                    @endphp
                                    <option
                                        value="{{ $optVal }}"
                                        @selected((string) $fValue === $optVal)
                                        @if($optI18n) data-i18n="{{ $optI18n }}" @endif
                                    >
                                        {{ $optLabel }}
                                    </option>
                                @endforeach
                            </x-ui.searchable-select>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif (isset($filtersSlot) && trim($filtersSlot) !== '')
            <div class="nova-filterbar__filters">
                {{ $filtersSlot }}
            </div>
        @endif

        <div class="nova-filterbar__actions">
            <x-ui.sort-button :id="$sortId" :dir="$sortDir" />

            <button
                type="button"
                id="{{ $resetId }}"
                class="btn btn-sm nova-reset-btn"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
                <span data-i18n="common.reset_filter">Reset Filter</span>
            </button>
        </div>
    </div>
</div>
