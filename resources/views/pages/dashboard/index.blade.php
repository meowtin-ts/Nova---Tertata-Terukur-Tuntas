@extends('layouts.app')

@section('content')
@include('pages.dashboard.partials.' . $roleKey)
@endsection

@push('modals')
    @include('pages.dashboard.partials.modals')
@endpush

@push('scripts')
    @include('pages.dashboard.scripts.script')
@endpush
