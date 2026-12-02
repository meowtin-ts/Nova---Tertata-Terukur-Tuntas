@props([
    'name' => '',
    'id' => null,
    'placeholder' => '-- Pilih --',
    'placeholderI18n' => null,
    'searchPlaceholder' => 'Cari opsi...',
    'searchPlaceholderI18n' => null,
    'emptyText' => 'Data tidak ditemukan',
    'required' => false,
    'allowClear' => true,
    'size' => 'md',
])

<select
    @if ($id) id="{{ $id }}" @endif
    @if ($name) name="{{ $name }}" @endif
    data-nova-select
    data-placeholder="{{ $placeholder }}"
    @if ($placeholderI18n) data-placeholder-i18n="{{ $placeholderI18n }}" @endif
    data-search-placeholder="{{ $searchPlaceholder }}"
    @if ($searchPlaceholderI18n) data-search-placeholder-i18n="{{ $searchPlaceholderI18n }}" @endif
    data-empty-text="{{ $emptyText }}"
    data-allow-clear="{{ $allowClear ? 'true' : 'false' }}"
    @if ($size === 'sm') data-size="sm" @endif
    @if ($required) required @endif
    {{ $attributes->merge(['class' => 'form-select form-select-solid']) }}
>
    {{ $slot }}
</select>
