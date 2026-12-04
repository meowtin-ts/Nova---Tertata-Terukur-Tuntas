@extends('layouts.app')

@section('action')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('user-management') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            <span data-i18n="common.back">Kembali</span>
        </a>
        @if(Auth::user()->role === 'admin' || (Auth::user()->role === 'manager' && $user->manager_id === Auth::id()))
        <a href="{{ route('user-management.edit', $user->id) }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
            </svg>
            <span data-i18n="common.edit">Edit</span>
        </a>
        @endif
    </div>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @include('pages.user-management.partials.detail-content', ['user' => $user])
    </div>
</div>
@endsection
