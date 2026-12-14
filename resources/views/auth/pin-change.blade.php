<x-layouts.gate title="Ganti PIN">
    <h1 class="text-2xl font-bold text-balance">Ganti PIN</h1>
    <p class="mt-2 text-muted">Perangkat lain akan diminta memasukkan PIN baru.</p>

    <form action="{{ route('pin.update') }}" method="POST" class="mt-7 space-y-5" novalidate>
        @csrf
        @method('PUT')
        <x-pin-input name="current_pin" label="PIN lama" focus />
        <x-pin-input label="PIN baru" />
        <x-pin-input name="pin_confirmation" label="Ulangi PIN baru" />
        <button type="submit" class="btn btn-primary w-full">Simpan PIN</button>
    </form>

    <p class="mt-8 text-sm"><a href="{{ route('dashboard') }}" class="font-semibold text-muted hover:text-ink">Batal</a></p>
</x-layouts.gate>
