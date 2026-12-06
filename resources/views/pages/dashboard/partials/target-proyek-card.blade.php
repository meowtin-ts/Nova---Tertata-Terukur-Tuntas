@php
    $totalTargetCount = $targetTasks->count();
    $completedTargetCount = $targetTasks->where('status', 'completed')->count();
@endphp

<div class="nova-col-goals">
    <div class="card h-100" id="novaTargetCardTrigger">
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head">
                    <h2 class="nova-card-title" data-i18n="dashboard.project_goals">Target Proyek:</h2>
                    <span class="badge badge-light-primary px-3 py-2" id="novaTargetCardCounter">{{ $completedTargetCount }}/{{ $totalTargetCount }}</span>
                </div>

                <div class="d-flex flex-column gap-1 nova-goal-list" id="novaTargetCardPreview">
                    @forelse ($targetTasks as $task)
                        @php
                            $isDone = $task->status === 'completed';
                            $prevStatus = in_array($task->previous_status, ['planning', 'running'], true)
                                ? $task->previous_status
                                : ($isDone ? 'running' : $task->status);
                        @endphp
                        <div
                            class="nova-goal-item {{ $isDone ? 'is-completed' : 'is-pending' }}"
                            data-task-id="{{ $task->id }}"
                            data-task-status="{{ $task->status }}"
                            data-prev-status="{{ $prevStatus }}"
                            data-task-name="{{ $task->nama }}"
                            data-project-code="{{ $task->project?->project_code ?? '' }}"
                        >
                            <button
                                type="button"
                                class="nova-goal-check-btn js-preview-toggle-task"
                                data-task-id="{{ $task->id }}"
                                aria-pressed="{{ $isDone ? 'true' : 'false' }}"
                                aria-label="Tandai {{ $task->nama }} selesai"
                            >
                                <span class="nova-goal-check {{ $isDone ? 'is-done' : '' }}" aria-hidden="true">
                                    @if ($isDone)
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    @endif
                                </span>
                            </button>
                            <span class="nova-goal-title text-truncate fw-medium flex-grow-1">{{ $task->nama }}</span>
                            <span class="fs-9 text-muted flex-shrink-0">{{ $task->project?->project_code ?? '' }}</span>
                        </div>
                    @empty
                        <div class="nova-empty-state py-4">
                            <p class="mb-0 fs-7" data-i18n="dashboard.no_projects">Belum ada target tugas terdaftar.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
