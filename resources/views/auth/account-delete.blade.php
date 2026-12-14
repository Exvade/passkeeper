<x-layouts.gate title="Hapus Akun">
    <h1 class="text-2xl font-bold text-balance">Hapus akun permanen</h1>
    <p class="mt-2 text-muted">Semua password, orang yang Anda tambahkan, dan akun Google yang terhubung akan dihapus. Ini tidak bisa
        dibatalkan. Export dulu kalau masih perlu.</p>

    <form action="{{ route('account.destroy') }}" method="POST" class="mt-7 space-y-5" novalidate>
        @csrf
        @method('DELETE')
        <div class="field @error('confirmation') has-error @enderror">
            <label for="confirmation">Ketik HAPUS</label>
            <input type="text" id="confirmation" name="confirmation" class="input" data-label="Konfirmasi"
                autocomplete="off" autocapitalize="characters" required autofocus>
            <p class="err" role="alert">{{ $errors->first('confirmation') }}</p>
        </div>
        <x-pin-input label="PIN" />
        <button type="submit" class="btn btn-danger w-full">Hapus akun</button>
    </form>

    <p class="mt-8 text-sm"><a href="{{ route('dashboard') }}"
            class="font-semibold text-muted hover:text-ink">Batal</a></p>
</x-layouts.gate>
