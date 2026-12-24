@props([
    'title',
    'subtitle' => null,
    'titleI18n' => null,
    'subtitleI18n' => null,
])

<section {{ $attributes->merge(['class' => 'nova-page-hero']) }} aria-label="{{ $title }}">
    <div class="nova-page-hero__content">
        <h2 class="nova-page-hero__title" @if ($titleI18n) data-i18n="{{ $titleI18n }}" @endif>{{ $title }}</h2>
        @if ($subtitle)
            <p class="nova-page-hero__subtitle mb-0" @if ($subtitleI18n) data-i18n="{{ $subtitleI18n }}" @endif>{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
