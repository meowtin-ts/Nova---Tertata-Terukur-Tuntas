@extends('base')

@section('action')
    <a href="{{ route('user-management.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold" data-bs-toggle="modal"
        data-bs-target="#kt_modal_create_campaign">Add Usereee</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            Ini dashboard
        </div>  
    </div>
@endsection
