@extends('layouts.app')

@section('content')
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <div>
                    <h3 class="fw-bold mb-1">Hak Akses Role</h3>
                    <div class="text-muted fs-7">Atur izin per fitur untuk role Manager dan Staff, seperti permission pada role Discord.</div>
                </div>
            </div>
        </div>

        <div class="card-body pt-0">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('access-control.update') }}">
                @csrf
                @method('PUT')

                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4">
                        <thead>
                            <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                <th>Fitur</th>
                                @foreach ($roles as $role)
                                    <th class="text-center min-w-100px">{{ $roleLabels[$role] ?? ucfirst($role) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($catalog as $groupKey => $group)
                                <tr class="bg-light">
                                    <td colspan="{{ count($roles) + 1 }}" class="fw-bold text-gray-800">
                                        {{ $group['label'] }}
                                    </td>
                                </tr>
                                @foreach ($group['permissions'] as $key => $label)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-gray-800">{{ $label }}</div>
                                            <div class="text-muted fs-8">{{ $key }}</div>
                                        </td>
                                        @foreach ($roles as $role)
                                            <td class="text-center">
                                                <input type="checkbox"
                                                    class="form-check-input"
                                                    name="permissions[{{ $role }}][]"
                                                    value="{{ $key }}"
                                                    @checked(in_array($key, $matrix[$role] ?? [], true))>
                                            </td>
                                        @endforeach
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
@endsection
