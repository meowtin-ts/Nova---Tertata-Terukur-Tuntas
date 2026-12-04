@extends('layouts.app')

@section('action')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            <span data-i18n="common.back">Kembali</span>
        </a>
        <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
            </svg>
            <span data-i18n="common.edit">Edit</span>
        </a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold mb-0" data-i18n="mom.detail">Detail Minutes of Meeting</h3>
            </div>
        </div>
        <div class="card-body" id="momShowPageBody">
            @include('pages.minutes-of-meeting.partials.detail-content')
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light fw-semibold" data-i18n="common.back">Kembali</a>
            <a href="{{ route('minutes-of-meeting.edit', $mom->id) }}" class="btn btn-primary fw-semibold" data-i18n="common.edit">Edit</a>
        </div>
    </div>
@endsection

@push('scripts')
    <div class="d-none" data-nova-page="mom-show" data-mom-json='@json($momData)'></div>
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['mom-show'] = function(pageEl) {
            const container = document.querySelector('#momShowPageBody [data-nova-mom-detail]');
            if (!container || container.dataset.novaPageInit === 'true') return;
            container.dataset.novaPageInit = 'true';
            try {
                const data = JSON.parse(pageEl.dataset.momJson || '{}');
                if (window.NovaUI?.renderMomDetail) {
                    window.NovaUI.renderMomDetail(container, data);
                }
            } catch (_) {}
        };
    </script>
@endpush
