<div>
    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <h2 class="nova-card-title" data-i18n="dashboard.last_projects">{{ $sectionTitle ?? 'Proyek Terakhir' }}</h2>
        <a href="{{ route('project.index') }}" class="text-muted text-decoration-none fw-medium fs-7 d-inline-flex align-items-center gap-1">
            <span data-i18n="dashboard.view_all">Lihat semua</span>
            <span aria-hidden="true">&rsaquo;</span>
        </a>
    </div>

    @if ($featuredProjects->isNotEmpty())
        <div class="row g-4">
            @foreach ($featuredProjects as $project)
                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('project.show', $project['id']) }}" class="nova-project-tile" data-project-id="{{ $project['id'] }}">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h3 class="text-white fw-semibold fs-5 mb-1">{{ $project['name'] }}</h3>
                                <div class="d-inline-flex align-items-center gap-2 fs-8 nova-text-on-dark-muted">
                                    <span class="rounded-circle d-inline-block nova-dot-6 js-tile-status-dot" style="background: {{ $project['dot_color'] }};"></span>
                                    <span class="js-tile-status-label" data-i18n="project.status_{{ $project['status'] }}">{{ $project['status_label'] }}</span>
                                    <span class="js-tile-progress-text">&bull; {{ $project['ring_pct'] }}%</span>
                                </div>
                            </div>

                            <div class="position-relative d-inline-flex align-items-center justify-content-center flex-shrink-0 nova-ring-36">
                                <svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true">
                                    <circle cx="18" cy="18" r="14" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="3"/>
                                    <circle class="js-tile-ring-circle" cx="18" cy="18" r="14" fill="none" stroke="#ffffff" stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-dasharray="{{ $project['ring_dasharray'] }}"
                                        transform="rotate(-90 18 18)"/>
                                </svg>
                            </div>
                        </div>

                        <div class="fs-8 nova-text-on-dark-muted">
                            @if ($project['last_meeting_formatted'])
                                <strong class="text-white fw-medium" data-i18n="dashboard.last_meeting">Meeting terakhir:</strong>
                                {{ $project['last_meeting_formatted'] }}
                            @else
                                <span data-i18n="dashboard.no_meeting">Belum ada meeting terjadwal</span>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @else
        <div class="card">
            <div class="card-body nova-empty-state">
                <p class="mb-0" data-i18n="dashboard.no_projects">Belum ada project.</p>
            </div>
        </div>
    @endif
</div>
