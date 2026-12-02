@props([
    'name' => '',
    'id' => null,
    'placeholder' => '-- Pilih --',
    'searchPlaceholder' => 'Cari opsi...',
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
    data-search-placeholder="{{ $searchPlaceholder }}"
    data-empty-text="{{ $emptyText }}"
    data-allow-clear="{{ $allowClear ? 'true' : 'false' }}"
    @if ($size === 'sm') data-size="sm" @endif
    @if ($required) required @endif
    {{ $attributes->merge(['class' => 'form-select form-select-solid']) }}
>
    {{ $slot }}
</select>
