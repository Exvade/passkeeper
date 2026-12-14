<x-layouts.gate title="Reset PIN">
    <h1 class="text-2xl font-bold text-balance">Buat PIN baru</h1>
    <p class="mt-2 text-muted">Akun Google Anda terverifikasi. Password yang tersimpan tidak berubah.</p>

    <form action="{{ route('pin.reset.store') }}" method="POST" class="mt-7 space-y-5" novalidate>
        @csrf
        <x-pin-input label="PIN baru" focus />
        <x-pin-input name="pin_confirmation" label="Ulangi PIN baru" />
        <button type="submit" class="btn btn-primary w-full">Simpan PIN</button>
    </form>

    <p class="mt-8 text-sm"><a href="{{ route('pin.verify') }}" class="font-semibold text-muted hover:text-ink">Batal</a></p>
</x-layouts.gate>
