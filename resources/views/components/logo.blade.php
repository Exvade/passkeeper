{{-- Logo PassKeeper. tile: kotak biru lengkap; tanpa tile: huruf P saja (mengikuti warna teks) --}}
@props(['tile' => true])
<svg viewBox="{{ $tile ? '41 49 380 392' : '112 102 239 339' }}" {{ $attributes }} aria-hidden="true">
    @if ($tile)
        <rect x="41" y="49" width="380" height="392" rx="62" fill="#fff" />
    @endif
    <path fill="{{ $tile ? '#365a9f' : 'currentColor' }}"
        d="M112 102h133c60 0 106 48 106 108 0 52-33 93-79 105l-11-48a63 63 0 1 0-61 0l-40 174h-48z" />
</svg>
