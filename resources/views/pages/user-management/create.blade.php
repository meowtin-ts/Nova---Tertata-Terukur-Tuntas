@extends('base')

@section('action')
<a href="{{ route('user-management.index') }}" class="btn btn-light-primary h-40px fs-7 fw-bold">
    <i class="ki-solid ki-arrow-left fs-4 me-1"></i>
    Back
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title fw-bold">Create User</h3>
    </div>
</div>
@endsection