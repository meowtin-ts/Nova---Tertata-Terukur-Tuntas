<div class="row g-6" style="overflow-x: hidden;">
    @forelse ($items as $month => $moms)
        {{-- COLUMN PER BULAN --}}
        <div class="col-12 col-md-6 col-xl-4">
            <h4 class="text-gray-700 mb-5 text-center">
                {{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}
            </h4>

            <div class="timeline">
                @foreach ($moms as $mom)
                    <div class="timeline-item">
                        <div class="timeline-line"></div>

                        {{-- ICON --}}
                        @php
                            $creatorPhoto = $mom->creator && $mom->creator->photo
                                ? url('/user-photo/' . basename($mom->creator->photo))
                                : (auth()->user()->photo ? url('/user-photo/' . basename(auth()->user()->photo)) : asset('media/avatars/blank.png'));
                            $catLabels = [
                                'notulensi' => ['Notulensi Rapat', 'mom.cat_minutes'],
                                'berita_acara' => ['Berita Acara', 'mom.cat_ba'],
                                'surat' => ['Surat', 'mom.cat_letter'],
                                'lainnya' => ['Dokumen Lain', 'mom.cat_other'],
                            ];
                            $catInfo = $catLabels[$mom->category ?? 'notulensi'] ?? $catLabels['notulensi'];
                        @endphp
                        <div class="timeline-icon symbol symbol-circle symbol-35px">
                            <div class="symbol-label p-0 overflow-hidden">
                                <img
                                    src="{{ $creatorPhoto }}"
                                    alt="{{ $mom->creator->name ?? 'Avatar' }}"
                                    class="w-100 h-100 object-fit-cover"
                                >
                            </div>
                        </div>

                        {{-- CONTENT --}}
                        <div class="timeline-content mb-6 mt-n1">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <div class="fw-bold fs-6 view-text">
                                            {{ format_localized_date($mom->meeting_date) }}
                                        </div>
                                        <span class="badge badge-light-primary fs-8" data-i18n="{{ $catInfo[1] }}">{{ $catInfo[0] }}</span>
                                    </div>

                                    <span class="badge badge-light mb-3 view-text text-truncate d-block" style="max-width: 100%;" title="{{ $mom->project->project_name ?? '-' }}">
                                        {{ $mom->project->project_name ?? '-' }}
                                    </span>

                                    <div class="d-flex justify-content-between fs-7 mb-2 view-text">
                                        <span class="text-capitalize">{{ $mom->project->status ?? 'planning' }}</span>
                                        <span class="fw-semibold">
                                            {{ $mom->meeting_time ? \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') . ' WIB' : '-' }}
                                        </span>
                                    </div>

                                    <div class="text-muted fs-7 mb-3 view-text" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; word-break: break-word;" title="{{ $mom->topic }}">
                                        {{ $mom->topic }}
                                    </div>

                                    <hr>

                                    {{-- UNIFORM KEBAB ACTION DROPDOWN --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2 pt-1">
                                        <a href="{{ route('mom.pdf', $mom->id) }}"
                                            target="_blank"
                                            rel="noopener"
                                            data-turbo="false"
                                            class="btn btn-sm nova-mom-btn nova-mom-btn--read d-inline-flex align-items-center gap-2 flex-grow-1 justify-content-center">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/>
                                            </svg>
                                            <span data-i18n="mom.download_pdf">Surat Konfirmasi.pdf</span>
                                        </a>

                                        <div class="dropdown nova-kebab-dropdown">
                                            <button type="button" class="btn btn-icon btn-sm nova-kebab-btn" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Aksi" data-i18n-aria="common.actions">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end nova-kebab-menu">
                                                <li>
                                                    <button type="button" class="dropdown-item nova-kebab-item nova-kebab-item--view btn-show" data-id="{{ $mom->id }}" role="menuitem">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                        <span data-i18n="common.view">Lihat Detail</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}" class="dropdown-item nova-kebab-item nova-kebab-item--edit" role="menuitem">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                                        <span data-i18n="common.edit">Edit</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item nova-kebab-item nova-kebab-item--danger btn-delete" data-id="{{ $mom->id }}" role="menuitem">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                        <span data-i18n="common.delete">Hapus</span>
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        {{-- EMPTY STATE --}}
        <div class="w-100">
            <div class="nova-empty-state py-15">
                <div class="nova-empty-state__icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>

                <h4 class="text-gray-700 mb-2" data-i18n="common.not_found">
                    Data tidak ditemukan
                </h4>

                <div class="text-muted fs-7 mb-4" data-i18n="common.not_found_desc">
                    Coba ubah kata kunci pencarian atau reset filter.
                </div>

                <a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path d="M12 5v14"/><path d="M5 12h14"/>
                    </svg>
                    <span data-i18n="mom.add">Tambah MoM</span>
                </a>
            </div>
        </div>
    @endforelse
</div>
