<div class="d-none" data-nova-page="user-create"></div>
@if ($errors->any())
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
@endif
