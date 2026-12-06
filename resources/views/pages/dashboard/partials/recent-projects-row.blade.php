<div>
    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <h2 class="nova-card-title" data-i18n="dashboard.last_projects">{{ $sectionTitle ?? 'Proyek Terakhir' }}</h2>
        <a href="{{ route('project.index') }}" class="text-muted text-decoration-none fw-medium fs-7 d-inline-flex align-items-center gap-1">
            <span data-i18n="dashboard.view_all">Lihat semua</span>
            <span aria-hidden="true">&rsaquo;</span>
        </a>
    </div>

    @if ($featuredProjects->count() > 0)
        <div class="row g-4">
            @foreach ($featuredProjects as $project)
                @php
                    $isFinished = $project->status === 'completed';
                    $ringPct = $project->progress > 0
                        ? (int) $project->progress
                        : ($isFinished ? 100 : ($project->status === 'running' ? 65 : 25));
                    $ringCirc = 2 * 3.14159 * 14;
                    $ringDash = $ringCirc * ($ringPct / 100);
                @endphp
                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('project.show', $project->id) }}" class="nova-project-tile">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h3 class="text-white fw-semibold fs-5 mb-1">{{ $project->project_name }}</h3>
                                <div class="d-inline-flex align-items-center gap-2 fs-8" style="color: var(--nova-text-on-dark-muted);">
                                    <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: {{ $isFinished ? '#22c55e' : ($project->status === 'running' ? '#4988C4' : '#9cb8db') }};"></span>
                                    <span data-i18n="project.status_{{ $project->status }}">{{ ucfirst($project->status) }}</span>
                                    <span>&bull; {{ $ringPct }}%</span>
                                </div>
                            </div>

                            <div class="position-relative d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                <svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true">
                                    <circle cx="18" cy="18" r="14" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="3"/>
                                    <circle cx="18" cy="18" r="14" fill="none" stroke="#ffffff" stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-dasharray="{{ number_format($ringDash, 2, '.', '') }} {{ number_format($ringCirc, 2, '.', '') }}"
                                        transform="rotate(-90 18 18)"/>
                                </svg>
                            </div>
                        </div>

                        <div class="fs-8" style="color: var(--nova-text-on-dark-muted);">
                            @if ($project->minutes_of_meetings_max_meeting_date)
                                <strong class="text-white fw-medium" data-i18n="dashboard.last_meeting">Meeting terakhir:</strong>
                                {{ format_localized_date($project->minutes_of_meetings_max_meeting_date) }}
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
