<div class="card h-100">
    <div class="card-body d-flex flex-column justify-content-between">
        <div>
            <div class="nova-card-head mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                        style="width: 34px; height: 34px; background: var(--nova-surface-subtle); color: var(--nova-primary);">
                        <i class="ki-outline ki-address-book fs-4" aria-hidden="true"></i>
                    </span>
                    <h2 class="nova-card-title">Ringkasan Client</h2>
                </div>
                <a href="{{ route('client') }}" class="text-muted text-decoration-none fw-medium fs-7">
                    Kelola Client &rsaquo;
                </a>
            </div>

            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="px-3 py-2 rounded-3 flex-fill" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                    <div class="fs-9 text-muted">Total Client</div>
                    <div class="fs-4 fw-bold">{{ $totalClients }}</div>
                </div>
                <div class="px-3 py-2 rounded-3 flex-fill" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                    <div class="fs-9 text-muted">Client Aktif</div>
                    <div class="fs-4 fw-bold text-success">{{ $activeClients }}</div>
                </div>
            </div>

            <div class="d-flex flex-column">
                @forelse ($recentClients as $c)
                    <a href="{{ route('client') }}" class="nova-list-row text-decoration-none">
                        <div class="min-w-0">
                            <div class="fw-semibold text-gray-900 text-truncate fs-7">{{ $c->client_name }}</div>
                            <div class="text-muted fs-9 text-truncate">{{ $c->pic_name ?: '-' }} &bull; {{ $c->client_type ?: 'Umum' }}</div>
                        </div>
                        <span class="badge {{ $c->status === 'active' ? 'badge-light-success' : 'badge-light-danger' }} fs-9">
                            {{ ucfirst($c->status) }}
                        </span>
                    </a>
                @empty
                    <div class="text-muted fs-8 py-3">Belum ada client terdaftar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
