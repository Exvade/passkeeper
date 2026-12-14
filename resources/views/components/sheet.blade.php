@props(['id', 'title', 'titleId' => null])
@php $titleId ??= $id . 'Title'; @endphp
<dialog id="{{ $id }}" {{ $attributes->merge(['class' => 'sheet']) }} aria-labelledby="{{ $titleId }}">
    <div class="sheet-head">
        <h2 id="{{ $titleId }}">{{ $title }}</h2>
        <button type="button" class="icon-btn" data-action="close" aria-label="Tutup"><x-icon name="x" /></button>
    </div>
    {{ $slot }}
</dialog>
