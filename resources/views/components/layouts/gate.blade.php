{{-- Halaman di luar brankas: login, PIN, hapus akun, error --}}
@props(['title'])
<x-layouts.base :title="$title">
    <div class="gate">
        <header class="gate-art">
            <a href="{{ url('/') }}" class="relative inline-flex items-center gap-2.5 font-bold text-lg">
                <x-logo class="h-9 w-auto" /> PassKeeper
            </a>
            <p class="relative hidden lg:block text-4xl font-bold leading-tight max-w-[14ch] text-balance">
                Satu brankas untuk password sekeluarga.</p>
            <x-logo :tile="false" class="mark" />
        </header>
        <main class="gate-body">
            <div class="gate-inner">{{ $slot }}</div>
        </main>
    </div>
</x-layouts.base>
