<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Akun - PassKeeper</title>
    @vite('resources/css/app.css')

    {{-- FONT LOAD --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
</head>

<body class="bg-slate-50 h-screen flex flex-col items-center justify-center font-sans antialiased text-slate-600">

    <div class="w-full max-w-sm px-6">

        {{-- CARD --}}
        <div class="bg-white p-8 rounded-2xl shadow-xl shadow-slate-200/50 border border-slate-100 text-center">

            {{-- HEADER --}}
            <div class="flex flex-col items-center justify-center gap-3 mb-6">
                <img src="{{ asset('passkeeper-logo.png') }}" alt="Logo"
                    class="w-10 h-10 object-contain grayscale opacity-80">
                <span
                    class="text-xs font-bold tracking-widest text-red-600 uppercase bg-red-50 px-2 py-1 rounded-md">Pengaturan</span>
            </div>

            {{-- TITLE --}}
            <h2 class="text-lg font-bold text-slate-900">Hapus Akun</h2>
            <p class="text-sm text-slate-500 mt-1 mb-8">Semua password dan akun Google yang terhubung akan dihapus permanen. Export dulu kalau masih perlu.</p>

            {{-- FORM --}}
            <form action="{{ route('account.destroy') }}" method="POST" class="space-y-4">
                @csrf
                @method('DELETE')

                <div class="text-left">
                    <label for="confirmation"
                        class="text-[10px] font-bold text-slate-400 uppercase tracking-wider ml-1">Ketik HAPUS</label>
                    <input type="text" id="confirmation" name="confirmation" autocomplete="off" autofocus required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 text-center text-lg text-slate-900 font-bold focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none transition mt-1">
                    @error('confirmation')
                        <p class="text-red-500 text-xs mt-1.5 font-medium pl-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="text-left">
                    <label for="pin"
                        class="text-[10px] font-bold text-slate-400 uppercase tracking-wider ml-1">PIN</label>
                    <input type="password" id="pin" name="pin" maxlength="6" inputmode="numeric" autocomplete="off"
                        required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 text-center text-2xl tracking-[0.5em] text-slate-900 font-bold font-mono focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none placeholder:text-slate-300 placeholder:tracking-widest transition mt-1"
                        placeholder="••••••">
                    @error('pin')
                        <p class="text-red-500 text-xs mt-1.5 font-medium pl-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4">
                    <button type="submit"
                        class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-3.5 rounded-xl transition shadow-lg shadow-red-600/20 active:scale-[0.98]">
                        Hapus Akun Permanen
                    </button>
                </div>
            </form>

        </div>

        {{-- FOOTER --}}
        <div class="text-center mt-8">
            <a href="{{ route('dashboard') }}" class="text-xs text-slate-400 hover:text-slate-600 font-medium transition">
                &larr; Batal
            </a>
        </div>

    </div>
</body>

</html>
