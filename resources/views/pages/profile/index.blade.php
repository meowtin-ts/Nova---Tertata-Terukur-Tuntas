@extends('layouts.app')

@section('content')
<section>
    <div class="container py-5">
        <div class="row d-flex justify-content-center align-items-center">
            <div class="col col-xl-10">
                <div class="card shadow-lg rounded p-5" style="border-radius: 1rem;">
                    <div class="row g-0">

                        {{-- FOTO --}}
                        <div class="col-md-6 col-lg-5 d-none d-md-block">
                            <img
                                src="{{ $user->photo
                                    ? url('user-photo/' . basename($user->photo))
                                    : asset('media/avatars/blank.png') }}"
                                class="img-fluid"
                                style="border-radius: 1rem;"
                                alt="User Photo"
                            >
                        </div>

                        {{-- INFO --}}
                        <div class="col-md-6 col-lg-7 d-flex align-items-center bg-light">
                            <div class="card-body p-4 p-lg-5 text-black">

                                <h4 class="fw-bold mb-2">{{ $user->name }}</h4>
                                <p class="text-muted mb-4">{{ $user->email }}</p>

                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge badge-light-primary fs-6">
                                        Total Project
                                    </span>

                                    <span class="badge badge-primary fs-6">
                                        {{ $projectCount }}
                                    </span>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
