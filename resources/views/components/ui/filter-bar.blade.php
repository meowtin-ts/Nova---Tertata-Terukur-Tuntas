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
                    <div class="nova-filterbar__item">
                        @if ($filter['type'] === 'date-range' || $filter['type'] === 'date')
                            <x-ui.date-picker
                                :id="$filter['id']"
                                :name="$filter['name']"
                                :mode="$filter['type'] === 'date-range' ? 'range' : 'single'"
                                size="sm"
                                :value="$filter['value']"
                                :placeholder="$filter['placeholder']"
                                :placeholder-i18n="$filter['placeholderI18n']"
                            />
                        @else
                            <x-ui.searchable-select
                                :id="$filter['id']"
                                :name="$filter['name']"
                                :placeholder="$filter['placeholder']"
                                :placeholder-i18n="$filter['placeholderI18n']"
                                :search-placeholder="$filter['searchPlaceholder']"
                                :search-placeholder-i18n="$filter['searchPlaceholderI18n']"
                                size="sm"
                            >
                                <option value="" @if($filter['placeholderI18n']) data-i18n="{{ $filter['placeholderI18n'] }}" @endif>{{ $filter['placeholder'] }}</option>
                                @foreach ($filter['options'] as $opt)
                                    <option
                                        value="{{ $opt['value'] }}"
                                        @selected($filter['value'] === $opt['value'])
                                        @if($opt['i18n']) data-i18n="{{ $opt['i18n'] }}" @endif
                                    >
                                        {{ $opt['label'] }}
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
