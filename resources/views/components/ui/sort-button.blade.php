@props([
    'id' => 'novaSortBtn',
    'dir' => 'asc',
])

@php
    $normalizedDir = $dir === 'desc' ? 'desc' : 'asc';
    $label = $normalizedDir === 'asc' ? 'Lama → Baru' : 'Baru → Lama';
@endphp

<button
    type="button"
    id="{{ $id }}"
    data-sort-dir="{{ $normalizedDir }}"
    aria-pressed="{{ $normalizedDir === 'desc' ? 'true' : 'false' }}"
    {{ $attributes->merge(['class' => 'nova-sort-btn']) }}
>
    <span data-nova-sort-icon aria-hidden="true">
        @if ($normalizedDir === 'asc')
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 5h10"/><path d="M11 9h7"/><path d="M11 13h4"/><path d="M3 17l3 3 3-3"/><path d="M6 18V4"/>
            </svg>
        @else
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 5h4"/><path d="M11 9h7"/><path d="M11 13h10"/><path d="M3 7l3-3 3 3"/><path d="M6 6v14"/>
            </svg>
        @endif
    </span>
    <span data-nova-sort-label data-i18n="{{ $normalizedDir === 'asc' ? 'common.sort_asc' : 'common.sort_desc' }}">{{ $label }}</span>
</button>
