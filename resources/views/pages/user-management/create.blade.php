@extends('layouts.app')

@section('action')
    <a href="{{ route('user-management') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-nova-cancel>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
        </svg>
        <span data-i18n="common.back">Kembali</span>
    </a>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger mb-5">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title fw-bold" data-i18n="users.create">Buat User</h3>
        </div>
        <div class="card-body">
            @include('pages.user-management.components.form', ['cancelUrl' => route('user-management')])
        </div>
    </div>
@endsection

@push('scripts')
    @include('pages.user-management.scripts.create')
    
    <div class="d-none" data-nova-page="user-create"></div>
    @if ($errors->any())
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
    @endif
@endpush
