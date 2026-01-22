@extends('layouts.app')

@section('content')
    {{-- COVER HEADER --}}
    <div class="position-relative overflow-hidden mb-5" style="height: 240px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="position-absolute w-100 h-100" style="opacity: 0.1; background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="1"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-11">

                {{-- PROFILE CARD --}}
                <div class="card shadow-sm border-0 rounded-4 mb-5" style="margin-top: -120px;">
                    <div class="card-body p-5">

                        <div class="row align-items-start">
                            {{-- LEFT COLUMN: AVATAR & INFO --}}
                            <div class="col-lg-4 text-center text-lg-start mb-5 mb-lg-0">
                                <div class="position-relative d-inline-block mb-4">
                                    <img src="{{ $user->photo ? url('user-photo/' . basename($user->photo)) : asset('media/avatars/blank.png') }}"
                                        class="rounded-circle   -lg border border-4 border-white"
                                        style="width: 140px; height: 140px; object-fit: cover;" alt="User Photo">
                                    
                                    {{-- Online Status Badge --}}
                                    <span class="position-absolute bottom-0 end-0 translate-middle-x badge rounded-pill bg-success" 
                                          style="width: 20px; height: 20px; border: 3px solid white;">
                                        <span class="visually-hidden">Online</span>
                                    </span>
                                </div>

                                <h3 class="fw-bold mb-1">{{ $user->name }}</h3>
                                <p class="text-muted mb-2">
                                    <i class="ki-duotone ki-sms fs-5 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    {{ $user->email }}
                                </p>
                                
                                {{-- Role Badge --}}
                                @php
                                    $roleColors = [
                                        'admin' => 'danger',
                                        'manager' => 'primary',
                                        'developer' => 'info',
                                        'client' => 'warning'
                                    ];
                                    $roleColor = $roleColors[$user->role] ?? 'secondary';
                                @endphp
                                <span class="badge badge-light-{{ $roleColor }} fs-7 px-3 py-2 mb-2">
                                    <i class="ki-duotone ki-shield-tick fs-6 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    {{ ucfirst($user->role) }}
                                </span>
                                
                                <br>
                                
                                <span class="badge badge-light-success fs-7 px-3 py-2">
                                    <i class="ki-duotone ki-check-circle fs-6 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    Active Account
                                </span>

                                {{-- QUICK ACTIONS --}}
                                <div class="d-flex flex-column gap-2 mt-4">
                                    <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm">
                                        <i class="ki-duotone ki-pencil fs-5 me-2">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        Edit Profile
                                    </a>

                                    <a href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                        class="btn btn-light-danger btn-sm">
                                        <i class="ki-duotone ki-exit-right fs-5 me-2">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        Logout
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </div>

                            {{-- RIGHT COLUMN: STATISTICS --}}
                            <div class="col-lg-8">
                                <h4 class="fw-bold mb-4">Profile Overview</h4>

                                {{-- STATS GRID --}}
                                <div class="row g-4 mb-5">
                                    {{-- Total Project --}}
                                    <div class="col-sm-6">
                                        <div class="card border border-primary border-dashed bg-light-primary h-100">
                                            <div class="card-body d-flex align-items-center p-4">
                                                <div class="symbol symbol-60px me-4">
                                                    <span class="symbol-label bg-primary">
                                                        <i class="ki-duotone ki-chart-simple fs-2x text-white">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                            <span class="path3"></span>
                                                            <span class="path4"></span>
                                                        </i>
                                                    </span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-700 fw-semibold d-block fs-7 mb-1">Total Projects</span>
                                                    <span class="text-gray-900 fw-bold fs-2">{{ $projectCount }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Completed Projects --}}
                                    <div class="col-sm-6">
                                        <div class="card border border-success border-dashed bg-light-success h-100">
                                            <div class="card-body d-flex align-items-center p-4">
                                                <div class="symbol symbol-60px me-4">
                                                    <span class="symbol-label bg-success">
                                                        <i class="ki-duotone ki-check-circle fs-2x text-white">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-700 fw-semibold d-block fs-7 mb-1">Completed</span>
                                                    <span class="text-gray-900 fw-bold fs-2">0</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- In Progress --}}
                                    <div class="col-sm-6">
                                        <div class="card border border-warning border-dashed bg-light-warning h-100">
                                            <div class="card-body d-flex align-items-center p-4">
                                                <div class="symbol symbol-60px me-4">
                                                    <span class="symbol-label bg-warning">
                                                        <i class="ki-duotone ki-loading fs-2x text-white">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-700 fw-semibold d-block fs-7 mb-1">In Progress</span>
                                                    <span class="text-gray-900 fw-bold fs-2">0</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Member Since --}}
                                    <div class="col-sm-6">
                                        <div class="card border border-info border-dashed bg-light-info h-100">
                                            <div class="card-body d-flex align-items-center p-4">
                                                <div class="symbol symbol-60px me-4">
                                                    <span class="symbol-label bg-info">
                                                        <i class="ki-duotone ki-calendar fs-2x text-white">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-700 fw-semibold d-block fs-7 mb-1">Member Since</span>
                                                    <span class="text-gray-900 fw-bold fs-6">{{ $user->created_at->format('M Y') }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ADDITIONAL INFO --}}
                                <div class="card bg-light border-0">
                                    <div class="card-body p-4">
                                        <h5 class="fw-bold mb-3">Account Information</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-user fs-2 text-primary me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">Full Name</span>
                                                        <span class="fw-semibold">{{ $user->name }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-sms fs-2 text-success me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">Email Address</span>
                                                        <span class="fw-semibold">{{ $user->email }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-shield-tick fs-2 text-info me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">Role</span>
                                                        <span class="badge badge-light-{{ $roleColor }}">{{ ucfirst($user->role) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-profile-user fs-2 text-warning me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                        <span class="path4"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">PIC User</span>
                                                        <span class="fw-semibold">{{ $user->pic_user ?? '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-calendar-tick fs-2 text-info me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                        <span class="path3"></span>
                                                        <span class="path4"></span>
                                                        <span class="path5"></span>
                                                        <span class="path6"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">Joined Date</span>
                                                        <span class="fw-semibold">{{ $user->created_at->format('d M Y') }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <i class="ki-duotone ki-shield-tick fs-2 text-success me-3">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>
                                                    <div>
                                                        <span class="text-muted fs-7 d-block">Account Status</span>
                                                        <span class="badge badge-success">Verified</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>

                {{-- RECENT ACTIVITY SECTION --}}
                <div class="row g-5">
                    {{-- Recent Projects --}}
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header border-0 pt-5">
                                <h3 class="card-title align-items-start flex-column">
                                    <span class="card-label fw-bold text-gray-800">Recent Projects</span>
                                    <span class="text-muted mt-1 fw-semibold fs-7">Latest project activities</span>
                                </h3>
                            </div>
                            <div class="card-body pt-5">
                                <div class="d-flex align-items-center mb-7">
                                    <div class="symbol symbol-50px me-5">
                                        <span class="symbol-label bg-light-primary">
                                            <i class="ki-duotone ki-chart-simple fs-2x text-primary">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                                <span class="path4"></span>
                                            </i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <a href="#" class="text-gray-800 text-hover-primary fs-6 fw-bold">No projects yet</a>
                                        <span class="text-muted fw-semibold d-block">Start creating your first project</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Quick Stats --}}
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header border-0 pt-5">
                                <h3 class="card-title align-items-start flex-column">
                                    <span class="card-label fw-bold text-gray-800">Activity Stats</span>
                                    <span class="text-muted mt-1 fw-semibold fs-7">This month's overview</span>
                                </h3>
                            </div>
                            <div class="card-body pt-5">
                                <div class="d-flex flex-stack mb-5">
                                    <div class="d-flex align-items-center me-2">
                                        <div class="symbol symbol-50px me-3">
                                            <div class="symbol-label bg-light-success">
                                                <i class="ki-duotone ki-check fs-2x text-success"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="text-gray-800 fw-bold fs-6 d-block">Tasks Completed</span>
                                            <span class="text-muted fw-semibold">0 this month</span>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-success fs-2 fw-bold">0</span>
                                </div>

                                <div class="d-flex flex-stack">
                                    <div class="d-flex align-items-center me-2">
                                        <div class="symbol symbol-50px me-3">
                                            <div class="symbol-label bg-light-warning">
                                                <i class="ki-duotone ki-time fs-2x text-warning">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="text-gray-800 fw-bold fs-6 d-block">Pending Tasks</span>
                                            <span class="text-muted fw-semibold">0 remaining</span>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-warning fs-2 fw-bold">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1) !important;
    }

    .symbol-label {
        transition: all 0.3s ease;
    }

    .card:hover .symbol-label {
        transform: scale(1.1);
    }
</style>
@endpush