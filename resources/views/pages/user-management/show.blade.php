<div class="card border-0 shadow-sm view-text">
    <div class="card-body">

        {{-- HEADER --}}
        <div class="d-flex align-items-center mb-5">
            <div class="symbol symbol-100px symbol-circle overflow-hidden me-5">
                <img
                    src="{{ $user->photo
                        ? url('/user-photo/' . basename($user->photo))
                        : asset('media/avatars/blank.png') }}"
                    alt="{{ $user->name }}"
                    style="width:100%;height:100%;object-fit:cover;{{ $user->photoStyle() }}">
            </div>

            <div class="flex-grow-1">
                <h3 class="mb-1 fw-bold view-text">{{ $user->name }}</h3>
                <div class="text-muted mb-2 view-text">{{ $user->email }}</div>

                <span class="badge badge-light-primary me-2">
                    {{ ucfirst($user->role ?? 'user') }}
                </span>

                <span class="badge badge-light-success">
                    {{ $user->status ?? 'Active' }}
                </span>
            </div>
        </div>

        {{-- INFO GRID --}}
        <div class="row g-4">
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">PIC User</div>
                    <div class="fw-bold fs-6 view-text">
                        {{ $user->pic_user ?? '-' }}
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Manager</div>
                    <div class="fw-bold fs-6 view-text">
                        {{ $user->manager?->name ?? '-' }}
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Created At</div>
                    <div class="fw-bold fs-6 view-text">
                        {{ $user->created_at?->format('d M Y') ?? '-' }}
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Last Update</div>
                    <div class="fw-bold fs-6 view-text">
                        {{ $user->updated_at?->diffForHumans() ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
