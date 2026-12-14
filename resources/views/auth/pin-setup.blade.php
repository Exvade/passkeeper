<x-layouts.gate title="Buat PIN">
    <h1 class="text-2xl font-bold text-balance">Buat PIN brankas</h1>
    <p class="mt-2 text-muted">PIN 6 digit ini diminta setiap kali brankas dibuka.</p>

    <form action="{{ route('pin.store') }}" method="POST" class="mt-7 space-y-5" novalidate>
        @csrf
        <x-pin-input label="PIN baru" focus />
        <x-pin-input name="pin_confirmation" label="Ulangi PIN baru" />
        <button type="submit" class="btn btn-primary w-full">Simpan PIN</button>
    </form>

    <form action="{{ route('logout') }}" method="POST" class="mt-8 text-sm">
        @csrf
        <button class="font-semibold text-muted hover:text-ink">Batal dan keluar</button>
    </form>
</x-layouts.gate>
