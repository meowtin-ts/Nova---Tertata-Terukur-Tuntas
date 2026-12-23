<div class="nova-col-goals">
    <div class="card h-100" id="novaTargetCardTrigger">
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head">
                    <h2 class="nova-card-title" data-i18n="dashboard.project_goals">Target Proyek:</h2>
                    <span class="badge badge-light-primary px-3 py-2" id="novaTargetCardCounter">{{ $targetTaskView['completed'] }}/{{ $targetTaskView['total'] }}</span>
                </div>

                <div class="d-flex flex-column gap-1 nova-goal-list" id="novaTargetCardPreview">
                    @forelse ($targetTaskView['items'] as $task)
                        <div
                            class="nova-goal-item {{ $task['is_done'] ? 'is-completed' : 'is-pending' }}"
                            data-task-id="{{ $task['id'] }}"
                            data-target-type="project"
                            data-task-status="{{ $task['status'] }}"
                            data-prev-status="{{ $task['prev_status'] }}"
                            data-task-name="{{ $task['nama'] }}"
                            data-project-id="{{ $task['project_id'] }}"
                            data-project-progress="{{ $task['project_progress'] }}"
                            data-project-status="{{ $task['project_status'] }}"
                            data-project-code="{{ $task['project_code'] }}"
                        >
                            <button
                                type="button"
                                class="nova-goal-check-btn js-preview-toggle-task"
                                data-task-id="{{ $task['id'] }}"
                                aria-pressed="{{ $task['is_done'] ? 'true' : 'false' }}"
                                aria-label="Tandai {{ $task['nama'] }} selesai"
                                data-i18n-aria="dashboard.target_toggle_aria"
                                @disabled(!auth()->user()?->hasPermission('manage_tasks'))
                            >
                                <span class="nova-goal-check {{ $task['is_done'] ? 'is-done' : '' }}" aria-hidden="true">
                                    @if ($task['is_done'])
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    @endif
                                </span>
                            </button>
                            <span class="nova-goal-title text-truncate fw-medium flex-grow-1">{{ $task['nama'] }}</span>
                            @if (!empty($task['project_id']))
                                <a href="{{ route('project.show', ['id' => $task['project_id']]) }}"
                                   class="badge badge-light-primary text-decoration-none fs-9 flex-shrink-0"
                                   title="Buka Project: {{ $task['project_name'] }}"
                                   data-i18n-title="dashboard.open_project">
                                    {{ $task['project_code'] ?: 'Project' }}
                                </a>
                            @else
                                <span class="fs-9 text-muted flex-shrink-0">{{ $task['project_code'] }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="nova-empty-state py-4">
                            <p class="mb-0 fs-7" data-i18n="dashboard.no_projects">Belum ada project terdaftar.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
