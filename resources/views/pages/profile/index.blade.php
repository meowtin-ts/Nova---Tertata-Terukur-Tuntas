@extends('layouts.app')

@section('content')
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-9 col-lg-10 col-md-11">

                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-body p-4 p-md-5">

                            <div class="row align-items-center">

                                {{-- AVATAR --}}
                                <div class="col-md-4 text-center mb-4 mb-md-0">
                                    <img src="{{ $user->photo ? url('user-photo/' . basename($user->photo)) : asset('media/avatars/blank.png') }}"
                                        class="rounded-circle img-fluid shadow"
                                        style="width: 160px; height: 160px; object-fit: cover;" alt="User Photo">

                                    <h5 class="fw-bold mt-3 mb-0">{{ $user->name }}</h5>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>

                                {{-- INFO --}}
                                <div class="col-md-8">
                                    <h4 class="fw-bold mb-4">Profile Overview</h4>

                                    <div class="row g-4">

                                        {{-- TOTAL PROJECT --}}
                                        <div class="col-sm-6">
                                            <div class="card border-0 shadow-sm rounded-3">
                                                <div class="card-body d-flex align-items-center">
                                                    <div class="symbol symbol-50px me-3">
                                                        <span class="symbol-label bg-light-primary">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="25"
                                                                height="25" fill="currentColor"
                                                                class="bi bi-journal-check" viewBox="0 0 16 16">
                                                                <path fill-rule="evenodd"
                                                                    d="M10.854 6.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 1 1 .708-.708L7.5 8.793l2.646-2.647a.5.5 0 0 1 .708 0" />
                                                                <path
                                                                    d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2" />
                                                                <path
                                                                    d="M1 5v-.5a.5.5 0 0 1 1 0V5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0V8h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0v.5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1z" />
                                                            </svg>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span class="text-muted d-block">Total Project</span>
                                                        <span class="fs-4 fw-bold">{{ $projectCount }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- ROLE / STATUS (CONTOH) --}}
                                        <div class="col-sm-6">
                                            <div class="card border-0 shadow-sm rounded-3">
                                                <div class="card-body d-flex align-items-center">
                                                    <div class="symbol symbol-50px me-3">
                                                        <span class="symbol-label bg-light-success">
                                                            <i class="ki-duotone ki-user fs-2 text-success"></i>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span class="text-muted d-block">Account Status</span>
                                                        <span class="badge badge-light-success fs-6">
                                                            Active
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    {{-- ACTION --}}
                                    <div class="mt-4">
                                        <a href="#" class="btn btn-primary me-2">
                                            <i class="ki-duotone ki-pencil fs-5 me-1"></i>
                                            Edit Profile
                                        </a>

                                        <a href="{{ route('logout') }}"
                                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                            class="btn btn-light-danger">
                                            <i class="ki-duotone ki-exit-right fs-5 me-1"></i>
                                            Logout
                                        </a>

                                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                            @csrf
                                        </form>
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
