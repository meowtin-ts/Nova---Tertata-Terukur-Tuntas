<form id="editUserForm" action="{{ url('user-management/' . $user->id) }}">
    @csrf
    @method('PUT')

    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="{{ $user->name }}" class="form-control">
    </div>

    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ $user->email }}" class="form-control">
    </div>

    <div class="col-md-6">
        <label class="form-label">Photo</label>
        <input type="file" name="photo" class="form-control form-control-solid">
    </div>

    <div class="text-end">
        <button type="submit" class="btn btn-primary" id="btnUpdateUser">
            Update
        </button>
    </div>
</form>
