<div class="d-flex gap-6" style="min-width: max-content">
    @forelse ($items as $month => $moms)
        {{-- COLUMN PER BULAN --}}
        <div class="w-350px">
            <h4 class="text-gray-700 mb-5 text-center">
                {{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}
            </h4>

            <div class="timeline">
                @foreach ($moms as $mom)
                    <div class="timeline-item">
                        <div class="timeline-line"></div>

                        {{-- ICON --}}
                        <div class="timeline-icon symbol symbol-circle symbol-35px">
                            <div class="symbol-label p-0 overflow-hidden">
                                <img
                                    src="{{ auth()->user()->photo
                                        ? url('/user-photo/' . basename(auth()->user()->photo))
                                        : asset('media/avatars/blank.png') }}"
                                    alt="Avatar"
                                    class="w-100 h-100 object-fit-cover"
                                >
                            </div>
                        </div>

                        {{-- CONTENT --}}
                        <div class="timeline-content mb-6 mt-n1">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="fw-bold fs-6 view-text">
                                        {{ \Carbon\Carbon::parse($mom->meeting_date)->format('d M Y') }}
                                    </div>

                                    <span class="badge badge-light mb-3 view-text">
                                        {{ $mom->project->project_name ?? '-' }}
                                    </span>

                                    <div class="d-flex justify-content-between fs-7 mb-2 view-text">
                                        <span>{{ $mom->project->status ?? 'Active' }}</span>
                                        <span class="fw-semibold">
                                            {{ \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') }} WIB
                                        </span>
                                    </div>

                                    <div class="text-muted fs-7 mb-3 view-text">
                                        {{ $mom->topic }}
                                    </div>

                                    <hr>

                                    {{-- ACTION --}}
                                    <div class="d-flex flex-column gap-2">
                                        <a href="{{ route('mom.pdf', $mom->id) }}"
                                            class="btn btn-light-danger btn-sm d-flex align-items-center">
                                            <i class="ki-solid ki-file fs-4 me-2"></i>
                                            Surat Konfirmasi.pdf
                                        </a>

                                        <button
                                            type="button"
                                            class="btn btn-light-primary btn-sm d-flex align-items-center btn-show"
                                            data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-eye fs-4 me-2"></i>
                                            Detail
                                        </button>

                                        <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}"
                                            class="btn btn-light-success btn-sm d-flex align-items-center">
                                            <i class="ki-solid ki-pencil fs-4 me-2"></i>
                                            Edit
                                        </a>

                                        <button
                                            type="button"
                                            class="btn btn-light-danger btn-sm d-flex align-items-center btn-delete"
                                            data-id="{{ $mom->id }}">
                                            <i class="ki-solid ki-trash fs-4 me-2"></i>
                                            Delete
                                        </button>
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
                    <i class="ki-solid ki-calendar-remove fs-2x text-muted"></i>
                </div>

                <h4 class="text-gray-700 mb-2">
                    Minutes of Meeting tidak ditemukan
                </h4>

                <div class="text-muted fs-7 mb-4">
                    Data MoM belum tersedia atau tidak sesuai dengan kata kunci / filter Anda
                </div>

                <a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-primary btn-sm">
                    <i class="ki-solid ki-plus fs-5 me-1"></i>
                    Buat MoM Baru
                </a>
            </div>
        </div>
    @endforelse
</div>
