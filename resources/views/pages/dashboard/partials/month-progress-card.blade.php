<div class="nova-col-month">
    <div class="card h-100">
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head mb-1">
                    <h2 class="nova-card-title" @if($titleI18n) data-i18n="{{ $titleI18n }}" @endif>{{ $title }}</h2>
                    <span class="badge {{ $badgeClass }} fs-9" @if($badgeI18n) data-i18n="{{ $badgeI18n }}" @endif>{{ $badgeLabel }}</span>
                </div>
                <p class="text-muted fs-8 mb-3">
                    <strong class="text-gray-900">{{ $subtitleStrong }}</strong>
                    @if($subtitleRestIsMonth)
                        <span class="js-month-subtitle" data-year="{{ $year }}" data-month="{{ $month }}">{{ $subtitleRest }}</span>
                    @else
                        <span @if($subtitleRestI18n) data-i18n="{{ $subtitleRestI18n }}" @endif>{{ $subtitleRest }}</span>
                    @endif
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

                <div class="position-relative d-inline-flex align-items-center justify-content-center nova-ring-104">
                    <svg width="104" height="104" viewBox="0 0 100 100" aria-hidden="true">
                        <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-surface-subtle)" stroke-width="7"/>
                        <circle cx="50" cy="50" r="29" fill="none" stroke="var(--nova-surface-muted)" stroke-width="5"/>
                        <circle cx="50" cy="50" r="38" fill="none" stroke="{{ $ringColor }}" stroke-width="7"
                            stroke-linecap="round"
                            stroke-dasharray="{{ $strokeDasharray }}"
                            transform="rotate(-90 50 50)"/>
                    </svg>
                    <div class="position-absolute text-center">
                        <div class="fw-bold text-gray-900 fs-5 lh-1">{{ $pct }}%</div>
                        <div class="text-muted nova-fs-2xs" data-i18n="{{ $pctLabelI18n }}">{{ $pctLabel }}</div>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 mt-3">
                @foreach (($actions ?? []) as $action)
                    @if (!empty($action['iconClass']))
                        <a href="{{ $action['href'] }}"
                           class="{{ $action['class'] }}"
                           title="{{ $action['title'] ?? '' }}"
                           aria-label="{{ $action['ariaLabel'] ?? '' }}"
                           @if (!empty($action['titleI18n'])) data-i18n-title="{{ $action['titleI18n'] }}" @endif
                           @if (!empty($action['ariaI18n'])) data-i18n-aria="{{ $action['ariaI18n'] }}" @endif>
                            <i class="{{ $action['iconClass'] }}" aria-hidden="true"></i>
                        </a>
                    @else
                        <a href="{{ $action['href'] }}" class="{{ $action['class'] }}">
                            <span @if (!empty($action['labelI18n'])) data-i18n="{{ $action['labelI18n'] }}" @endif>{{ $action['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
