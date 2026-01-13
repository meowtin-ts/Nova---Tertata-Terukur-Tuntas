@extends('base')

@section('action')
<a href="{{ route('project.index') }}"
   class="btn btn-light-primary h-40px fs-7 fw-bold">
    <i class="ki-duotone ki-arrow-left fs-4 me-1"></i>
    Back
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title fw-bold">Edit Project</h3>
        <div class="text-muted fs-7">
            {{ $project->project_code }}
        </div>
    </div>

    <form method="POST" action="{{ route('project.update', $project->id) }}">
        @csrf
        @method('PUT')

        <div class="card-body">
            <div class="row g-5">

                <!-- Project Name -->
                <div class="col-md-6">
                    <label class="required form-label">Project Name</label>
                    <input type="text"
                           name="project_name"
                           class="form-control form-control-solid @error('project_name') is-invalid @enderror"
                           value="{{ old('project_name', $project->project_name) }}"
                           required>
                    @error('project_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Client -->
                <div class="col-md-6">
                    <label class="required form-label">Client</label>
                    <select name="client_id"
                            class="form-select form-select-solid @error('client_id') is-invalid @enderror"
                            required>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}"
                                {{ old('client_id', $project->client_id) == $client->id ? 'selected' : '' }}>
                                {{ $client->client_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Project Type -->
                <div class="col-md-4">
                    <label class="form-label">Project Type</label>
                    <input type="text"
                           name="project_type"
                           class="form-control form-control-solid"
                           value="{{ old('project_type', $project->project_type) }}">
                </div>

                <!-- Priority -->
                <div class="col-md-4">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select form-select-solid">
                        <option value="low" {{ old('priority', $project->priority)=='low'?'selected':'' }}>Low</option>
                        <option value="medium" {{ old('priority', $project->priority)=='medium'?'selected':'' }}>Medium</option>
                        <option value="high" {{ old('priority', $project->priority)=='high'?'selected':'' }}>High</option>
                    </select>
                </div>

                <!-- Status -->
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-solid">
                        <option value="planning" {{ $project->status=='planning'?'selected':'' }}>Planning</option>
                        <option value="running" {{ $project->status=='running'?'selected':'' }}>Running</option>
                        <option value="completed" {{ $project->status=='completed'?'selected':'' }}>Completed</option>
                        <option value="cancelled" {{ $project->status=='cancelled'?'selected':'' }}>Cancelled</option>
                    </select>
                </div>

                <!-- Phase -->
                <div class="col-md-4">
                    <label class="form-label">Phase</label>
                    <select name="phase" class="form-select form-select-solid">
                        <option value="pra" {{ $project->phase=='pra'?'selected':'' }}>Pra Project</option>
                        <option value="pelaksanaan" {{ $project->phase=='pelaksanaan'?'selected':'' }}>Pelaksanaan</option>
                        <option value="pasca" {{ $project->phase=='pasca'?'selected':'' }}>Pasca Project</option>
                    </select>
                </div>

                <!-- Start Date -->
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date"
                           name="start_date"
                           class="form-control form-control-solid"
                           value="{{ old('start_date', optional($project->start_date)->format('Y-m-d')) }}">
                </div>

                <!-- End Date -->
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date"
                           name="end_date"
                           class="form-control form-control-solid"
                           value="{{ old('end_date', optional($project->end_date)->format('Y-m-d')) }}">
                </div>

                <!-- Description -->
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description"
                              rows="4"
                              class="form-control form-control-solid">{{ old('description', $project->description) }}</textarea>
                </div>

            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('project.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="ki-duotone ki-save fs-4 me-1"></i>
                Update Project
            </button>
        </div>
    </form>
</div>
@endsection
