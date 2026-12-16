<div class="card h-100">
    <div class="card-body d-flex flex-column justify-content-between">
        <div>
            <div class="nova-card-head mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle nova-dash-icon-box">
                        <i class="ki-outline ki-address-book fs-4" aria-hidden="true"></i>
                    </span>
                    <h2 class="nova-card-title" data-i18n="dashboard.client_summary">Ringkasan Client</h2>
                </div>
                <a href="{{ route('client') }}" class="text-muted text-decoration-none fw-medium fs-7">
                    <span data-i18n="dashboard.manage_clients">Kelola Client</span> &rsaquo;
                </a>
            </div>

            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="px-3 py-2 rounded-3 flex-fill nova-glass-tile">
                    <div class="fs-9 text-muted" data-i18n="dashboard.total_clients">Total Client</div>
                    <div class="fs-4 fw-bold">{{ $totalClients }}</div>
                </div>
                <div class="px-3 py-2 rounded-3 flex-fill nova-glass-tile">
                    <div class="fs-9 text-muted" data-i18n="dashboard.active_clients">Client Aktif</div>
                    <div class="fs-4 fw-bold text-success">{{ $activeClients }}</div>
                </div>
            </div>

            <div class="d-flex flex-column nova-client-list">
                @forelse ($recentClients as $client)
                    <a href="{{ route('client') }}" class="nova-list-row text-decoration-none">
                        <div class="min-w-0">
                            <div class="fw-semibold text-gray-900 text-truncate fs-7">{{ $client['client_name'] }}</div>
                            <div class="text-muted fs-9 text-truncate">
                                {{ $client['pic_name'] ?: '-' }} &bull;
                                @if ($client['client_type_key'])
                                    <span data-i18n="{{ $client['client_type_key'] }}">{{ $client['client_type'] }}</span>
                                @elseif ($client['show_general_type'])
                                    <span data-i18n="dashboard.client_type_general">Umum</span>
                                @else
                                    <span>{{ $client['client_type'] }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="badge {{ $client['status_badge_class'] }} fs-9" data-i18n="{{ $client['status_key'] }}">
                            {{ $client['status_label'] }}
                        </span>
                    </a>
                @empty
                    <div class="text-muted fs-8 py-3" data-i18n="dashboard.no_clients">Belum ada client terdaftar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
