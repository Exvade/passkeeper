<x-layouts.base title="Brankas" theme="#14213d" class="show-fab" data-idle-ms="{{ \App\Support\PinLock::IDLE_SECONDS * 1000 }}"
    data-locked-url="{{ route('pin.verify') }}" data-keep-alive-url="{{ route('pin.keep-alive') }}">
    <div id="vault" class="shell">
        <header class="side">
            <div class="side-brand"><x-logo class="h-8 w-auto" /> PassKeeper</div>

            <nav class="owners" aria-label="Pemilik password">
                @foreach ($owners as $o)
                    <button type="button" class="owner" data-action="owner" data-owner="{{ $o['key'] }}"
                        data-name="{{ $o['name'] }}" aria-pressed="{{ $person === $o['key'] ? 'true' : 'false' }}">
                        <span class="truncate max-w-40">{{ $o['name'] }}</span> <b>{{ $o['count'] }}</b>
                    </button>
                @endforeach
                <button type="button" class="owner add" data-action="person-add"><x-icon name="user-plus" /> Tambah
                    orang</button>
            </nav>

            <div class="side-tools">
                <button type="button" data-action="settings" aria-label="Pengaturan"><x-icon name="settings" />
                    <span>Pengaturan</span></button>
                <form id="lockForm" action="{{ route('pin.lock') }}" method="POST" class="contents">
                    @csrf
                    <button type="submit" aria-label="Kunci brankas"><x-icon name="lock" /> <span>Kunci brankas</span></button>
                </form>
            </div>
        </header>

        <main class="main">
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-1 min-h-11">
                        <h1 id="ownerTitle" class="text-2xl lg:text-3xl font-bold truncate">
                            {{ $names[$person] ?? 'Semua' }}</h1>
                        <button type="button" id="ownerEdit" class="icon-btn" data-action="person-edit" hidden
                            aria-label="Ubah nama atau hapus orang ini"><x-icon name="edit-2" class="icon w-4.5! h-4.5!" /></button>
                    </div>
                    <p id="ownerCount" class="text-sm text-muted" aria-live="polite">&nbsp;</p>
                </div>
                <button type="button" class="btn btn-primary fab" data-action="add"><x-icon name="plus" /> Tambah</button>
            </div>

            <div class="relative mt-4">
                <label for="search" class="sr-only">Cari password</label>
                <x-icon name="search" class="icon absolute left-4 top-3.5 text-muted pointer-events-none" />
                <input type="text" id="search" class="input pl-12! pr-12!" placeholder="Cari aplikasi atau username"
                    autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search">
                <button type="button" id="clearSearch" class="icon-btn absolute! right-0.5 top-0.5" data-action="clear-search"
                    aria-label="Hapus pencarian" hidden><x-icon name="x" /></button>
            </div>

            <div class="flex items-center gap-3 mt-4 mb-4">
                <div class="flex gap-2 overflow-x-auto no-scrollbar flex-1 -mx-4 px-4 lg:mx-0 lg:px-0 py-1">
                    @foreach (['Semua', ...\App\Models\Password::CATEGORIES] as $cat)
                        <button type="button" class="chip" data-action="category" data-category="{{ $cat }}"
                            aria-pressed="{{ $category === $cat ? 'true' : 'false' }}">{{ $cat }}</button>
                    @endforeach
                </div>
                @if ($people->isNotEmpty())
                    <button type="button" id="pickToggle" class="icon-btn" data-action="pick" data-tip="Pilih & pindahkan"
                        aria-label="Pilih dan pindahkan password"><x-icon name="check-square" /></button>
                @endif
            </div>

            <ul id="rows" class="rows">
                @foreach ($passwords as $pass)
                    @include('partials.row')
                @endforeach
            </ul>

            <div id="empty" class="text-center py-16 px-6" hidden>
                <x-logo :tile="false" class="h-16 mx-auto text-line" />
                <h2 id="emptyTitle" class="mt-5 text-lg font-bold"></h2>
                <p id="emptyText" class="mt-1 text-muted"></p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <button type="button" id="emptyMove" class="btn btn-primary" data-action="move-here">Pindahkan dari
                        Saya</button>
                    <button type="button" id="emptyAll" class="btn btn-primary" data-action="search-all">Lihat di Semua</button>
                    <button type="button" id="emptyReset" class="btn btn-quiet" data-action="reset">Hapus filter</button>
                </div>
            </div>
        </main>
    </div>

    <div id="movebar" class="movebar flex flex-wrap items-center justify-between gap-x-4 gap-y-2" hidden>
        <div class="flex items-center gap-4 text-sm">
            <span id="moveCount" class="font-bold" aria-live="polite"></span>
            <button type="button" id="pickAll" class="link" data-action="pick-all"></button>
        </div>
        <div class="flex gap-2 max-sm:w-full">
            <button type="button" class="btn btn-quiet" data-action="pick-cancel">Batal</button>
            <button type="button" id="moveGo" class="btn btn-primary max-sm:flex-1" data-action="move-go"></button>
        </div>
    </div>

    @include('partials.sheets')
</x-layouts.base>
