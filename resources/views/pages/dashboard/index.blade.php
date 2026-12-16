@extends('layouts.app')

@section('content')
@include('pages.dashboard.partials.' . $roleKey)
@endsection

@push('modals')
    @include('pages.dashboard.modals.weekly-performance-modal')
@endpush

@push('scripts')
@include('pages.dashboard.scripts.script')
<div
    class="d-none"
    data-nova-page="dashboard-index"
    data-nova-config="{{ json_encode([
        'toggleUrlBase' => url('/dashboard/targets'),
        'roleStats' => $rolePerformanceStats,
    ]) }}"
></div>
@endpush
