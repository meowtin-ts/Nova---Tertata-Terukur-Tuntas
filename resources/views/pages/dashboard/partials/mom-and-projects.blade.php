<div class="nova-col-tasks d-flex flex-column">
    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <h2 class="nova-card-title" data-i18n="dashboard.mom_this_month" data-i18n-params='@json(["count" => $momCountDisplay])'>MoM Bulan Ini ({{ $momCountDisplay }})</h2>
        <a href="{{ route('minutes-of-meeting.index') }}" class="text-muted text-decoration-none fw-medium fs-7 d-inline-flex align-items-center gap-1">
            <span data-i18n="dashboard.open_archive">Buka arsip</span>
            <span aria-hidden="true">&rsaquo;</span>
        </a>
    </div>

    <div class="nova-task-cards flex-grow-1">
        @forelse ($recentMoms as $idx => $mom)
            <div class="nova-task-note {{ $idx === 0 ? 'nova-task-note--tilted' : '' }}">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-900" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                        </svg>
                    </span>
                    <a href="{{ route('minutes-of-meeting.show', $mom->id) }}" class="text-gray-900 text-decoration-none fw-bold fs-5 lh-1" title="Detail MoM" aria-label="Detail {{ $mom->topic }}">
                        &hellip;
                    </a>
                </div>

                <div class="mb-3">
                    <a href="{{ route('minutes-of-meeting.show', $mom->id) }}" class="text-gray-900 text-decoration-none fw-semibold fs-6 d-block mb-1">
                        {{ \Illuminate\Support\Str::limit($mom->topic, 46) }}
                    </a>
                    <div class="text-muted fs-8 text-truncate">
                        {{ $mom->project->project_name ?? '-' }}
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-2">
                    <span class="text-muted fs-8 fw-medium">
                        {{ format_localized_date($mom->meeting_date) }} &bull; {{ $mom->meeting_time ? \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') : '-' }}
                    </span>
                    <a href="{{ route('minutes-of-meeting.show', $mom->id) }}"
                       class="d-inline-flex align-items-center justify-content-center rounded-3 text-decoration-none"
                       style="width: 34px; height: 34px; {{ $idx === 0 ? 'background: var(--nova-surface-dark); color: #fff;' : 'background: var(--nova-surface-muted); color: var(--nova-text-primary);' }}"
                       aria-label="Buka MoM {{ $mom->topic }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                    </a>
                </div>
            </div>
        @empty
            <div class="nova-task-note justify-content-center align-items-center text-center">
                <div class="text-muted fs-7" data-i18n="dashboard.no_mom_month">Tidak ada MoM bulan ini</div>
            </div>
        @endforelse

        @if (auth()->user()->role !== 'staff')
            <a href="{{ route('minutes-of-meeting.create') }}" class="nova-task-add">
                <span class="fs-4 lh-1">+</span>
                <span data-i18n="dashboard.add_mom">Tambah MoM</span>
            </a>
        @else
            <a href="{{ route('minutes-of-meeting.index') }}" class="nova-task-add">
                <span class="fs-4 lh-1">&rsaquo;</span>
                <span data-i18n="dashboard.open_archive">Buka arsip MoM</span>
            </a>
        @endif
    </div>
</div>
