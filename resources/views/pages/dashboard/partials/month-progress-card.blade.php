@php
    $circumference = 2 * 3.14159 * 38;
    $strokeDash = $circumference * (($pct ?? 0) / 100);
@endphp

<div class="nova-col-month">
    <div class="card h-100">
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head mb-1">
                    <h2 class="nova-card-title" @if(!empty($titleI18n)) data-i18n="{{ $titleI18n }}" @endif>{{ $title }}</h2>
                    <span class="badge {{ $badgeClass }} fs-9">{{ $badgeLabel }}</span>
                </div>
                <p class="text-muted fs-8 mb-3">
                    {!! $subtitleHtml !!}
                </p>
            </div>

            <div class="d-flex align-items-center justify-content-between gap-3 my-1">
                <div class="nova-month-legend d-flex flex-column gap-2 fs-8">
                    @foreach ($legendItems as $item)
                        <div class="nova-month-legend__item">
                            <span class="nova-legend-dot {{ $item['dotClass'] }}" aria-hidden="true"></span>
                            <span><span data-i18n="{{ $item['i18n'] }}">{{ $item['label'] }}</span> ({{ $item['count'] }})</span>
                        </div>
                    @endforeach
                </div>

                <div class="position-relative d-inline-flex align-items-center justify-content-center" style="width: 104px; height: 104px;">
                    <svg width="104" height="104" viewBox="0 0 100 100" aria-hidden="true">
                        <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-surface-subtle)" stroke-width="7"/>
                        <circle cx="50" cy="50" r="29" fill="none" stroke="var(--nova-surface-muted)" stroke-width="5"/>
                        <circle cx="50" cy="50" r="38" fill="none" stroke="{{ $ringColor ?? 'var(--nova-legend-active)' }}" stroke-width="7"
                            stroke-linecap="round"
                            stroke-dasharray="{{ number_format($strokeDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                            transform="rotate(-90 50 50)"/>
                    </svg>
                    <div class="position-absolute text-center">
                        <div class="fw-bold text-gray-900 fs-5 lh-1">{{ $pct }}%</div>
                        <div class="text-muted" style="font-size: 0.65rem;" data-i18n="{{ $pctLabelI18n }}">{{ $pctLabel }}</div>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 mt-3">
                {!! $actionsHtml !!}
            </div>
        </div>
    </div>
</div>
