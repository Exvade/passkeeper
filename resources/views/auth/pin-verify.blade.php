<x-layouts.gate title="Buka Brankas">
    <h1 class="text-2xl font-bold text-balance">Masukkan PIN</h1>
    <p class="mt-2 text-muted">Masuk sebagai <span class="font-semibold text-ink break-all">{{ Auth::user()->email }}</span></p>

    <form action="{{ route('pin.check') }}" method="POST" class="mt-7 space-y-5" novalidate data-autosubmit>
        @csrf
        <x-pin-input label="PIN 6 digit" hide-label focus />
        <button type="submit" class="btn btn-primary w-full">Buka brankas</button>
    </form>

    <div class="mt-8 flex flex-wrap justify-between gap-x-6 gap-y-3 text-sm">
        <form action="{{ route('pin.forgot') }}" method="POST">
            @csrf
            <button class="link">Lupa PIN?</button>
        </form>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="font-semibold text-muted hover:text-ink">Ganti akun</button>
        </form>
    </div>
</x-layouts.gate>
