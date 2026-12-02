@props([
    'name' => '',
    'id' => null,
    'value' => '',
    'mode' => 'single',
    'enableTime' => false,
    'placeholder' => null,
    'placeholderI18n' => null,
    'required' => false,
    'size' => 'md',
])

<input
    type="text"
    @if ($id) id="{{ $id }}" @endif
    @if ($name) name="{{ $name }}" @endif
    value="{{ $value }}"
    data-nova-datepicker
    data-mode="{{ $mode }}"
    data-enable-time="{{ $enableTime ? 'true' : 'false' }}"
    @if ($placeholder) data-placeholder="{{ $placeholder }}" @endif
    @if ($placeholderI18n) data-placeholder-i18n="{{ $placeholderI18n }}" @endif
    @if ($size === 'sm') data-size="sm" @endif
    @if ($required) required @endif
    {{ $attributes->merge(['class' => 'form-control form-control-solid']) }}
/>
