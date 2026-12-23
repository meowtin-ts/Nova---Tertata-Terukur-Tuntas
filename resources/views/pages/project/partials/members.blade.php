{{-- 5. ANGGOTA PROJECT --}}
<section class="nova-detail-section" id="projectMembersSection">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h6 class="nova-detail-section__title mb-0">
            <span data-i18n="project.members_title">Anggota Project</span>
            <span>({{ $members->count() }})</span>
        </h6>
        @if ($canManageMembers)
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalAddMember">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14"/><path d="M5 12h14"/>
                </svg>
                <span data-i18n="project.members_add">Tambah Anggota</span>
            </button>
        @endif
    </div>

    @if ($members->isEmpty())
        <div class="nova-members-empty">
            <span class="nova-members-empty__icon"><i class="ki-outline ki-profile-user" aria-hidden="true"></i></span>
            <p class="text-muted mb-0" data-i18n="project.members_empty">Belum ada anggota di project ini.</p>
        </div>
    @else
        <div class="row g-3">
            @foreach ($members as $member)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="nova-member-card">
                        <div class="nova-member-card__top">
                            <img src="{{ $member->user?->photoUrl() ?? asset('media/avatars/blank.png') }}"
                                alt="{{ $member->user->name ?? 'Anggota' }}"
                                class="nova-member-card__avatar"
                                style="{{ $member->user?->photoStyle() }}">
                            <div class="d-flex flex-column min-w-0">
                                <span class="nova-member-card__name">{{ $member->user->name ?? '-' }}</span>
                                <span class="text-muted fs-8 text-truncate">{{ $member->user->email ?? '' }}</span>
                            </div>
                        </div>
                        <div class="nova-member-card__meta">
                            <span class="badge {{ $member->role_badge_class }}">{{ $member->role_label }}</span>
                            @if ($member->user)
                                <span class="badge {{ $member->user->role_badge_class }} text-capitalize">{{ $member->user->role }}</span>
                                @if ($member->user->category)
                                    <span class="badge {{ $member->user->category_badge_class }}">{{ $member->user->category_label }}</span>
                                @endif
                            @endif
                        </div>
                        <div class="nova-member-card__footer">
                            <span class="nova-member-card__since">Bergabung {{ $member->created_at ? $member->created_at->format('d-m-Y') : '-' }}</span>
                            @if ($canManageMembers)
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-icon btn-sm btn-light js-member-edit"
                                        data-id="{{ $member->id }}"
                                        data-name="{{ $member->user->name ?? '' }}"
                                        data-role="{{ $member->role }}"
                                        aria-label="Edit role anggota" title="Edit role">
                                        <i class="ki-outline ki-pencil fs-5" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" class="btn btn-icon btn-sm btn-light-danger js-member-delete"
                                        data-id="{{ $member->id }}"
                                        data-name="{{ $member->user->name ?? '' }}"
                                        aria-label="Hapus anggota" title="Hapus anggota">
                                        <i class="ki-outline ki-trash fs-5" aria-hidden="true"></i>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
