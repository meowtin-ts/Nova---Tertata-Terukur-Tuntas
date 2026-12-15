@props([
    'name' => 'participant_ids',
    'id' => null,
    'placeholder' => '-- Pilih Peserta --',
    'users' => [],
    'selectedIds' => [],
])

<select
    @if ($id) id="{{ $id }}" @endif
    name="{{ $name }}[]"
    multiple
    data-nova-select
    data-placeholder="{{ $placeholder }}"
    data-search-placeholder="Cari peserta..."
    data-allow-clear="true"
    {{ $attributes->merge(['class' => 'form-select form-select-solid']) }}
>
    @forelse ($users as $user)
        <option value="{{ $user->id }}" 
            {{ in_array($user->id, (array) $selectedIds) ? 'selected' : '' }}>
            {{ $user->name }} ({{ ucfirst($user->role ?? 'staff') }})
        </option>
    @empty
        <option disabled>Tidak ada user tersedia</option>
    @endforelse
</select>
