@extends('layouts.app')

@section('content')
    {{-- COVER HEADER --}}
    <div class="position-relative overflow-hidden mb-5" style="height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="position-absolute w-100 h-100" style="opacity: 0.1; background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="1"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-9 col-lg-10">

                {{-- BREADCRUMB --}}
                <div class="mb-5" style="margin-top: -80px;">
                    <a href="{{ route('profile.index') }}" class="btn btn-sm btn-light-primary" data-nova-cancel>
                        <i class="ki-duotone ki-arrow-left fs-5 me-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Back to Profile
                    </a>
                </div>

                <form id="profileEditForm" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- PROFILE PHOTO CARD --}}
                    <div class="card shadow-sm border-0 rounded-4 mb-5">
                        <div class="card-header border-0 pt-6">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">Profile Photo</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">Update your profile picture</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-lg-4 text-center mb-4 mb-lg-0">
                                    <div class="image-input image-input-outline" data-kt-image-input="true">
                                        <div class="image-input-wrapper w-150px h-150px rounded-circle" 
                                             style="background-image: url('{{ $user->photo ? url('user-photo/' . basename($user->photo)) : asset('media/avatars/blank.png') }}'); background-size: cover; background-position: center;"></div>
                                        
                                        <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" 
                                               data-kt-image-input-action="change" 
                                               data-bs-toggle="tooltip" 
                                               title="Change photo">
                                            <i class="ki-duotone ki-pencil fs-7">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            <input type="file" name="photo" accept=".png, .jpg, .jpeg" id="photoInput"/>
                                            <input type="hidden" name="photo_remove" />
                                        </label>

                                        <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" 
                                            data-kt-image-input-action="cancel" 
                                            data-bs-toggle="tooltip" 
                                            title="Cancel photo">
                                            <i class="ki-duotone ki-cross fs-2">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </span>

                                        <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" 
                                            data-kt-image-input-action="remove" 
                                            data-bs-toggle="tooltip" 
                                            title="Remove photo">
                                            <i class="ki-duotone ki-cross fs-2">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <div class="alert alert-light-info d-flex align-items-center p-4">
                                        <i class="ki-duotone ki-information fs-2x text-info me-4">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                        </i>
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold">Allowed file types: png, jpg, jpeg.</span>
                                            <span class="text-muted">Maximum file size: 2MB</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- PERSONAL INFORMATION CARD --}}
                    <div class="card shadow-sm border-0 rounded-4 mb-5">
                        <div class="card-header border-0 pt-6">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">Personal Information</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">Update your personal details</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row g-5">
                                {{-- Full Name --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold required">Full Name</label>
                                    <input type="text" 
                                           name="name" 
                                           class="form-control form-control-lg @error('name') is-invalid @enderror" 
                                           placeholder="Enter your full name"
                                           value="{{ old('name', $user->name) }}"
                                           required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Email --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold required">Email Address</label>
                                    <input type="email" 
                                           name="email" 
                                           class="form-control form-control-lg @error('email') is-invalid @enderror" 
                                           placeholder="Enter your email"
                                           value="{{ old('email', $user->email) }}"
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- PIC User --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">PIC User</label>
                                    <input type="text" 
                                           name="pic_user" 
                                           class="form-control form-control-lg @error('pic_user') is-invalid @enderror" 
                                           placeholder="Enter PIC name"
                                           value="{{ old('pic_user', $user->pic_user) }}">
                                    @error('pic_user')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Role (readonly) --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Role</label>
                                    <input type="text" 
                                           class="form-control form-control-lg view-field" 
                                           value="{{ ucfirst($user->role) }}"
                                           readonly>
                                    <div class="form-text">Role cannot be changed from profile settings</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- CHANGE PASSWORD CARD --}}
                    <div class="card shadow-sm border-0 rounded-4 mb-5">
                        <div class="card-header border-0 pt-6">
                            <h3 class="card-title align-items-start flex-column">
                                <span class="card-label fw-bold text-gray-800">Change Password</span>
                                <span class="text-muted mt-1 fw-semibold fs-7">Leave blank if you don't want to change</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row g-5">
                                {{-- Current Password --}}
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Current Password</label>
                                    <div class="position-relative">
                                        <input type="password" 
                                               name="current_password" 
                                               id="currentPassword"
                                               class="form-control form-control-lg @error('current_password') is-invalid @enderror" 
                                               placeholder="Enter current password">
                                        <button type="button" class="btn btn-sm btn-icon position-absolute translate-middle top-50 end-0 me-3" onclick="togglePassword('currentPassword')">
                                            <i class="ki-duotone ki-eye fs-2" id="currentPasswordIcon">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                            </i>
                                        </button>
                                    </div>
                                    @error('current_password')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- New Password --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">New Password</label>
                                    <div class="position-relative">
                                        <input type="password" 
                                               name="password" 
                                               id="newPassword"
                                               class="form-control form-control-lg @error('password') is-invalid @enderror" 
                                               placeholder="Enter new password">
                                        <button type="button" class="btn btn-sm btn-icon position-absolute translate-middle top-50 end-0 me-3" onclick="togglePassword('newPassword')">
                                            <i class="ki-duotone ki-eye fs-2" id="newPasswordIcon">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                            </i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Confirm Password --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Confirm New Password</label>
                                    <div class="position-relative">
                                        <input type="password" 
                                               name="password_confirmation" 
                                               id="confirmPassword"
                                               class="form-control form-control-lg" 
                                               placeholder="Confirm new password">
                                        <button type="button" class="btn btn-sm btn-icon position-absolute translate-middle top-50 end-0 me-3" onclick="togglePassword('confirmPassword')">
                                            <i class="ki-duotone ki-eye fs-2" id="confirmPasswordIcon">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                            </i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="alert alert-light-warning d-flex align-items-center p-4">
                                        <i class="ki-duotone ki-shield-tick fs-2x text-warning me-4">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        <div>
                                            <span class="fw-semibold d-block">Password must contain:</span>
                                            <ul class="mb-0 mt-2">
                                                <li>At least 8 characters</li>
                                                <li>Mix of uppercase and lowercase letters</li>
                                                <li>At least one number</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ACTION BUTTONS --}}
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <a href="{{ route('profile.index') }}" class="btn btn-light-secondary btn-lg" data-nova-cancel>
                                <i class="ki-duotone ki-cross fs-3 me-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="ki-duotone ki-check fs-3 me-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Save Changes
                            </button>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Toggle Password Visibility
    function togglePassword(inputId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(inputId + 'Icon');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('ki-eye');
            icon.classList.add('ki-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('ki-eye-slash');
            icon.classList.add('ki-eye');
        }
    }

    // Image Input Preview
    const photoInput = document.getElementById('photoInput');
    if (photoInput) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const wrapper = document.querySelector('.image-input-wrapper');
                    wrapper.style.backgroundImage = `url('${e.target.result}')`;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // KTImageInput initialization (if using Keen Theme)
    if (typeof KTImageInput !== 'undefined') {
        var imageInput = document.querySelector('[data-kt-image-input="true"]');
        if (imageInput) {
            new KTImageInput(imageInput);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        NovaUI.initDirtyFormGuard('#profileEditForm', {
            cancelSelector: '[data-nova-cancel]',
            confirmSave: true,
            saveTitle: 'Simpan Perubahan Profil?',
            saveDescription: 'Apakah Anda yakin ingin menyimpan pembaruan profil Anda?',
            saveConfirmText: 'Ya, Simpan'
        });
    });
</script>
@endpush

@push('styles')
<style>
    .image-input-wrapper {
        transition: all 0.3s ease;
    }
    
    .image-input:hover .image-input-wrapper {
        transform: scale(1.05);
    }

    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
    }

    .btn {
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
</style>
@endpush