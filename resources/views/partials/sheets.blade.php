{{-- DETAIL --}}
<x-sheet id="detail" class="drawer" title="" title-id="detailName">
    <div class="flex items-center gap-3">
        <span id="detailAvatar" class="contents"></span>
        <span class="flex flex-wrap gap-1.5 flex-1"><span id="detailOwner" class="tag"></span> <span id="detailCategory"
                class="tag"></span></span>
        <button type="button" id="detailStar" class="icon-btn star" data-action="star" aria-pressed="false"
            aria-label="Favorit"><x-icon name="star" /></button>
    </div>

    <dl class="mt-5 divide-y divide-line border-y border-line">
        <div class="flex items-center gap-1 py-3">
            <div class="flex-1 min-w-0">
                <dt class="text-sm text-muted">Username</dt>
                <dd id="detailUser" class="font-semibold break-all"></dd>
            </div>
            <button type="button" class="icon-btn" data-action="copy-user" aria-label="Salin username"><x-icon
                    name="copy" /></button>
        </div>
        <div class="flex items-center gap-1 py-3">
            <div class="flex-1 min-w-0">
                <dt class="text-sm text-muted">Password</dt>
                <dd id="detailPassword" class="font-mono text-lg break-all" aria-live="polite"></dd>
            </div>
            <button type="button" class="icon-btn" data-action="reveal" aria-pressed="false" aria-label="Lihat password">
                <span data-off><x-icon name="eye" /></span><span data-on hidden><x-icon name="eye-off" /></span></button>
        </div>
        <div id="detailSite" class="flex items-center gap-1 py-3">
            <div class="flex-1 min-w-0">
                <dt class="text-sm text-muted">Website</dt>
                <dd id="detailUrl" class="font-semibold truncate"></dd>
            </div>
            <a id="detailOpen" class="icon-btn" target="_blank" rel="noopener noreferrer"
                aria-label="Buka website di tab baru"><x-icon name="external-link" /></a>
        </div>
    </dl>

    <button type="button" class="btn btn-primary w-full mt-5" data-action="copy-password"><x-icon name="copy" /> Salin
        password</button>
    <div class="grid grid-cols-2 gap-3 mt-3">
        <button type="button" class="btn btn-quiet" data-action="edit"><x-icon name="edit-2" /> Edit</button>
        <button type="button" class="btn btn-quiet text-danger!" data-action="ask-delete"><x-icon name="trash-2" />
            Hapus</button>
    </div>
</x-sheet>

{{-- TAMBAH / EDIT --}}
<x-sheet id="passwordDialog" title="Tambah password" title-id="passwordTitle">
    <form id="passwordForm" method="POST" data-store="{{ route('passwords.store') }}" class="space-y-5" novalidate data-ajax>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="field">
            <label for="site_name">Aplikasi</label>
            <input type="text" id="site_name" name="site_name" class="input" data-label="Aplikasi" maxlength="255"
                autocomplete="off" placeholder="Misal: Netflix" required>
            <p class="err" role="alert"></p>
        </div>
        <div class="field">
            <label for="username">Username atau email</label>
            <input type="text" id="username" name="username" class="input" data-label="Username" maxlength="255"
                autocomplete="off" autocapitalize="none" spellcheck="false" required>
            <p class="err" role="alert"></p>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div class="relative">
                <input type="password" id="password" name="password" class="input font-mono pr-13!" data-label="Password"
                    autocomplete="new-password" autocapitalize="none" spellcheck="false">
                <button type="button" class="icon-btn absolute! right-0.5 top-0.5" data-action="peek"
                    aria-label="Lihat password"><span data-off><x-icon name="eye" /></span><span data-on hidden><x-icon
                            name="eye-off" /></span></button>
            </div>
            <p class="err" role="alert"></p>
        </div>
        @if ($people->isNotEmpty())
            <div class="field" role="radiogroup" aria-labelledby="ownerLabel">
                <p id="ownerLabel" class="label">Milik</p>
                <div class="choice">
                    <label><input type="radio" name="person_id" value="" class="sr-only"><span>Saya</span></label>
                    @foreach ($people as $p)
                        <label><input type="radio" name="person_id" value="{{ $p->id }}"
                                class="sr-only"><span>{{ $p->name }}</span></label>
                    @endforeach
                </div>
                <p class="err" role="alert"></p>
            </div>
        @endif
        <div class="field" role="radiogroup" aria-labelledby="categoryLabel">
            <p id="categoryLabel" class="label">Kategori</p>
            <div class="choice">
                @foreach (\App\Models\Password::CATEGORIES as $cat)
                    <label><input type="radio" name="category" value="{{ $cat }}" data-label="Kategori" class="sr-only"
                            required><span>{{ $cat }}</span></label>
                @endforeach
            </div>
            <p class="err" role="alert"></p>
        </div>
        <div class="field">
            <label for="site_url">Website <span class="font-normal text-muted">(opsional)</span></label>
            <input type="text" id="site_url" name="site_url" class="input" inputmode="url" maxlength="255"
                autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="https://">
            <p class="err" role="alert"></p>
        </div>
        <button type="submit" class="btn btn-primary w-full">Simpan</button>
    </form>
</x-sheet>

{{-- HAPUS PASSWORD --}}
<x-sheet id="deleteDialog" title="Hapus password ini?">
    <p class="text-muted">Password <strong id="deleteName" class="text-ink break-words"></strong> akan dihapus permanen
        dan tidak bisa dikembalikan.</p>
    <form id="deleteForm" method="POST" class="grid grid-cols-2 gap-3 mt-6" novalidate data-ajax>
        @csrf @method('DELETE')
        <button type="button" class="btn btn-quiet" data-action="close">Batal</button>
        <button type="submit" class="btn btn-danger">Hapus</button>
    </form>
</x-sheet>

{{-- ORANG --}}
<x-sheet id="personDialog" title="Tambah orang" title-id="personTitle">
    <p class="text-muted">Password-nya punya tab sendiri, terpisah dari milik Anda.</p>
    <form id="personForm" method="POST" class="space-y-5 mt-5" novalidate data-ajax>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="field">
            <label for="personName">Nama</label>
            <input type="text" id="personName" name="name" class="input" data-label="Nama" maxlength="50"
                autocomplete="off" placeholder="Misal: Ibu" required>
            <p class="err" role="alert"></p>
        </div>
        <button type="submit" class="btn btn-primary w-full">Simpan</button>
    </form>
    <form id="personDelete" method="POST" class="mt-6 pt-5 border-t border-line" novalidate data-ajax hidden>
        @csrf @method('DELETE')
        <button type="submit" class="font-semibold text-danger hover:underline underline-offset-4">Hapus orang ini</button>
        <p class="text-sm text-muted mt-1">Password-nya tidak ikut terhapus, tapi pindah ke tab Saya.</p>
    </form>
</x-sheet>

{{-- PINDAHKAN --}}
<x-sheet id="moveDialog" title="Pindahkan ke siapa?">
    <form id="moveForm" action="{{ route('passwords.move') }}" method="POST" class="-mx-3" novalidate data-ajax>
        @csrf @method('PATCH')
        <div id="moveIds"></div>
        <button type="submit" name="person_id" value="" class="menu-item"><x-icon name="corner-up-right"
                class="icon text-muted" /> Saya</button>
        @foreach ($people as $p)
            <button type="submit" name="person_id" value="{{ $p->id }}" class="menu-item"><x-icon
                    name="corner-up-right" class="icon text-muted" /> {{ $p->name }}</button>
        @endforeach
    </form>
</x-sheet>

{{-- PENGATURAN --}}
<x-sheet id="settings" title="Pengaturan">
    <p class="text-sm text-muted">Masuk sebagai <span
            class="font-semibold text-ink break-all">{{ Auth::user()->name }}</span></p>

    <h3 class="font-bold mt-6">Akun Google terhubung</h3>
    <ul class="mt-2 divide-y divide-line border-y border-line">
        @foreach ($accounts as $acc)
            <li class="flex items-center gap-2 min-h-13">
                <span class="flex-1 min-w-0 font-semibold text-[0.9375rem] truncate">{{ $acc->email }}</span>
                @if ($accounts->count() > 1)
                    <button type="button" class="icon-btn hover:text-danger!" data-action="ask-unlink"
                        data-url="{{ route('social-accounts.destroy', $acc->id) }}" data-email="{{ $acc->email }}"
                        aria-label="Putuskan {{ $acc->email }}"><x-icon name="trash-2" /></button>
                @endif
            </li>
        @endforeach
    </ul>
    <a href="{{ route('auth.google') }}" class="menu-item -mx-3 w-auto! mt-1"><x-icon name="plus"
            class="icon text-muted" /> Hubungkan akun lain</a>

    <h3 class="font-bold mt-5">Keamanan dan data</h3>
    <div class="-mx-3 mt-1">
        <a href="{{ route('pin.change') }}" class="menu-item"><x-icon name="key" class="icon text-muted" /> Ganti PIN</a>
        <button type="button" class="menu-item" data-action="ask-export"><x-icon name="download" class="icon text-muted" />
            Export CSV</button>
        <a href="{{ route('privacy') }}" class="menu-item"><x-icon name="shield" class="icon text-muted" /> Kebijakan
            Privasi</a>
        <a href="{{ route('account.delete') }}" class="menu-item text-danger"><x-icon name="trash-2" /> Hapus akun</a>
    </div>
    <form action="{{ route('logout') }}" method="POST" class="mt-5">
        @csrf
        <button type="submit" class="btn btn-quiet w-full"><x-icon name="log-out" /> Keluar</button>
    </form>
</x-sheet>

{{-- PUTUSKAN AKUN GOOGLE --}}
<x-sheet id="unlinkDialog" title="Putuskan akun Google?">
    <p class="text-muted"><strong id="unlinkEmail" class="text-ink break-all"></strong> tidak bisa lagi dipakai masuk ke
        brankas ini.</p>
    <form id="unlinkForm" method="POST" class="space-y-5 mt-5" novalidate data-ajax>
        @csrf @method('DELETE')
        <x-pin-input id="unlinkPin" label="Masukkan PIN" />
        <button type="submit" class="btn btn-danger w-full">Putuskan</button>
    </form>
</x-sheet>

{{-- EXPORT --}}
<x-sheet id="exportDialog" title="Export semua password">
    <p class="text-muted">File CSV berisi password asli tanpa enkripsi. Simpan di tempat aman, lalu hapus setelah
        dipakai.</p>
    <form id="exportForm" action="{{ route('passwords.export') }}" method="POST" class="space-y-5 mt-5" novalidate
        data-ajax>
        @csrf
        <x-pin-input id="exportPin" label="Masukkan PIN" />
        <button type="submit" class="btn btn-primary w-full">Unduh CSV</button>
    </form>
</x-sheet>
