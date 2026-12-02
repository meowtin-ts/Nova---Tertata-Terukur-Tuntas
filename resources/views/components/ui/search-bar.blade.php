@props([
    'id' => 'novaSearchInput',
    'name' => 'search',
    'value' => '',
    'placeholder' => 'Cari data...',
    'placeholderI18n' => null,
])

<div class="nova-search-box">
    <span class="nova-search-box__icon" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.3-4.3"></path>
        </svg>
    </span>
    <input
        type="text"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        @if ($placeholderI18n) data-i18n-placeholder="{{ $placeholderI18n }}" @endif
        autocomplete="off"
        aria-label="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'form-control form-control-solid nova-search-box__input']) }}
    />
    <button
        type="button"
        class="nova-search-box__clear d-none"
        data-nova-search-clear
        aria-label="Hapus pencarian"
        data-i18n-aria="common.clear_search"
    >
        &times;
    </button>
</div>
