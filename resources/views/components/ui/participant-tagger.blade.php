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
    @forelse ($options as $option)
        <option value="{{ $option['id'] }}" @if ($option['selected']) selected @endif>
            {{ $option['label'] }}
        </option>
    @empty
        <option disabled>Tidak ada user tersedia</option>
    @endforelse
</select>
