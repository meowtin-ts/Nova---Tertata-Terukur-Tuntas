@extends('base')

@section('action')
    @if (auth()->check() && auth()->user()->role !== 'staff')
        <a href="{{ route('project.create') }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            <span data-i18n="project.add">Tambah Project</span>
        </a>
    @endif
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <a href="{{ route('project.index') }}" class="btn btn-primary btn-sm" data-i18n="dashboard.view_all_projects">Lihat Semua Project</a>
    </div>
</div>
@endsection
