@extends('layouts.app')

@section('content')
    <div class="card mb-5">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <div>
                    <h3 class="fw-bold mb-1">Hak Akses User</h3>
                    <div class="text-muted fs-7">Pilih user dulu, lalu centang fitur yang boleh dipakai user tersebut.</div>
                </div>
            </div>
        </div>

        <div class="card-body pt-0">
            <form method="GET" action="{{ route('access-control.index') }}" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="userSelect" class="form-label fw-semibold">Pilih User</label>
                    <select name="user" id="userSelect" class="form-select">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected($selected && $selected->id === $user->id)>
                                {{ $user->name }} — {{ $user->role_label }}{{ $user->category ? ' / ' . $user->category_label : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-light-primary">Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    @if ($selected)
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <div>
                        <h3 class="fw-bold mb-1">{{ $selected->name }}</h3>
                        <div class="text-muted fs-7">
                            {{ $selected->email }}
                            <span class="badge {{ $selected->role_badge_class }} ms-2">{{ $selected->role_label }}</span>
                            @if ($selected->category)
                                <span class="badge {{ $selected->category_badge_class }} ms-1">{{ $selected->category_label }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-toolbar">
                    <button type="button" class="btn btn-sm btn-light me-2" id="checkAll">Centang semua</button>
                    <button type="button" class="btn btn-sm btn-light" id="uncheckAll">Hapus centang</button>
                </div>
            </div>

            <div class="card-body pt-0">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('access-control.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="user_id" value="{{ $selected->id }}">

                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-4">
                            <thead>
                                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                    <th>Fitur</th>
                                    <th class="text-center min-w-100px">Boleh dipakai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($catalog as $groupKey => $group)
                                    <tr class="bg-light">
                                        <td colspan="2" class="fw-bold text-gray-800">{{ $group['label'] }}</td>
                                    </tr>
                                    @foreach ($group['permissions'] as $key => $label)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-gray-800">{{ $label }}</div>
                                                <div class="text-muted fs-8">{{ $key }}</div>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox"
                                                    class="form-check-input permission-checkbox"
                                                    name="permissions[]"
                                                    value="{{ $key }}"
                                                    @checked(in_array($key, $selectedPermissions, true))>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end mt-5">
                        <button type="submit" class="btn btn-primary">Simpan Hak Akses</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="d-none" data-nova-page="access-control"></div>
@endsection

@push('scripts')
    @include('pages.access-control.scripts.index')
@endpush
