@if ($passwords->isEmpty())
    {{-- Empty State --}}
    <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-slate-300 shadow-sm col-span-full">
        <div class="bg-slate-50 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
            <i data-feather="inbox" class="w-8 h-8"></i>
        </div>
        @php $filtered = request('search') || !in_array(request('category'), [null, '', 'Semua']); @endphp
        <h3 class="text-slate-800 font-semibold text-lg">Tidak ada data</h3>
        @if ($currentPerson && !$filtered)
            <p class="text-slate-500 text-sm mt-1">Belum ada password milik {{ $currentPerson->name }}.</p>
            <a href="{{ route('dashboard', ['person' => 'me', 'move_to' => $currentPerson->id]) }}"
                class="inline-flex items-center gap-2 mt-5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition">
                <i data-feather="corner-up-right" class="w-4 h-4"></i> Pindahkan dari tab Saya</a>
            <p class="text-slate-400 text-xs mt-3">atau klik Tambah untuk membuat yang baru.</p>
        @else
            <p class="text-slate-500 text-sm mt-1">{{ $filtered ? 'Tidak ada password yang cocok.' : 'Belum ada password di sini.' }}</p>
        @endif
        @if ($filtered)
            <a href="{{ route('dashboard', ['person' => $person]) }}"
                class="text-indigo-600 mt-3 inline-block font-medium hover:underline text-sm">Reset Filter</a>
        @endif
    </div>
@else
    {{-- Grid Layout --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($passwords as $pass)
            @php
                // Hanya http/https, dan hanya nama domain yang dikirim untuk mengambil ikon
                $siteUrl = preg_match('#^https?://#i', (string) $pass->site_url) ? $pass->site_url : null;
                $siteHost = $siteUrl ? parse_url($siteUrl, PHP_URL_HOST) : null;
            @endphp
            <div
                class="bg-white hover:shadow-lg hover:-translate-y-1 p-6 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-200 transition-all duration-300 group relative flex flex-col justify-between {{ $pass->is_favorite ? '!border-amber-200 !shadow-amber-100 ring-1 ring-amber-100' : '' }}">

                {{-- Mode pilih: seluruh kartu bisa diketuk --}}
                <label class="select-overlay absolute inset-0 z-10 cursor-pointer">
                    <input type="checkbox" class="select-box peer sr-only" value="{{ $pass->id }}"
                        onchange="toggleSelect(this)" aria-label="Pilih {{ $pass->site_name }}">
                    <span
                        class="absolute inset-0 rounded-2xl border-2 border-transparent peer-checked:border-indigo-600 peer-checked:bg-indigo-600/5 peer-focus-visible:border-indigo-400"></span>
                    <span
                        class="absolute top-5 right-5 w-7 h-7 rounded-full border-2 border-slate-300 bg-white text-transparent peer-checked:bg-indigo-600 peer-checked:border-indigo-600 peer-checked:text-white flex items-center justify-center"><i
                            data-feather="check" class="w-4 h-4"></i></span>
                </label>

                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-5">
                    <div class="flex items-center gap-4 overflow-hidden">
                        {{-- Favicon / Icon --}}
                        @if ($siteHost)
                            <div
                                class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-100 p-1 flex items-center justify-center shrink-0">
                                <img src="https://www.google.com/s2/favicons?domain={{ urlencode($siteHost) }}&sz=64" alt="" referrerpolicy="no-referrer"
                                    class="w-8 h-8 object-contain">
                            </div>
                        @else
                            <div
                                class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-xl shrink-0">
                                {{ mb_substr($pass->site_name, 0, 1) }}
                            </div>
                        @endif

                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-800 text-lg leading-tight truncate"
                                title="{{ $pass->site_name }}">{{ $pass->site_name }}</h3>
                            <span
                                class="inline-flex mt-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500 border border-slate-200">
                                {{ $pass->category }}
                            </span>
                            @if ($person === 'all')
                                <span
                                    class="inline-flex mt-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-600 border border-indigo-100">
                                    {{ $pass->person?->name ?? 'Saya' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Top Actions --}}
                    <div class="card-actions flex gap-1 shrink-0">
                        <button onclick="toggleFavorite({{ $pass->id }}, this)"
                            class="p-2 transition rounded-lg hover:bg-amber-50 text-slate-400 hover:text-amber-500"
                            title="Favorite">
                            <i data-feather="star"
                                class="w-5 h-5 {{ $pass->is_favorite ? 'star-active' : 'star-inactive' }}"></i>
                        </button>
                        <button onclick='openEditModal(@json($pass))'
                            class="p-2 text-slate-400 hover:text-indigo-600 transition rounded-lg hover:bg-indigo-50">
                            <i data-feather="edit-2" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                {{-- Credentials Area --}}
                <div class="mb-5 space-y-3">
                    {{-- Username Row --}}
                    <div
                        class="flex justify-between items-center text-xs font-medium bg-slate-50 p-2.5 rounded-lg border border-slate-200 group-hover:border-slate-300 transition">
                        <span class="text-slate-500 truncate mr-2">User: <span
                                class="text-slate-700 font-bold select-all">{{ $pass->username }}</span></span>
                        <button onclick="copyText(this.dataset.copy)" data-copy="{{ $pass->username }}"
                            class="text-slate-400 hover:text-indigo-600 transition shrink-0" title="Salin Username">
                            <i data-feather="copy" class="w-4 h-4"></i>
                        </button>
                    </div>

                    {{-- Password Row (Reveal then Copy Logic) --}}
                    <div
                        class="bg-slate-50 rounded-xl p-2.5 flex justify-between items-center border border-slate-200 group-hover:border-slate-300 transition relative">

                        {{-- Input Password (Awalnya Hidden & Dummy Value) --}}
                        <input type="password" id="pass-input-{{ $pass->id }}" value="DUMMYPASS123" readonly
                            class="bg-transparent border-none text-slate-600 w-full focus:ring-0 text-sm font-mono tracking-widest px-2 cursor-default selection:bg-indigo-100 selection:text-indigo-700">

                        {{-- Action Button (Mata -> Copy) --}}
                        <button onclick="handlePasswordAction({{ $pass->id }}, this)" data-state="hidden"
                            class="p-2 text-slate-400 hover:text-indigo-600 transition hover:bg-white rounded-lg shadow-sm active:scale-95 flex items-center justify-center border border-transparent hover:border-slate-100 shrink-0"
                            title="Lihat Password">
                            {{-- Default Icon: Eye --}}
                            <i data-feather="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="flex justify-between items-center pt-4 border-t border-slate-100 mt-auto">
                    @if ($siteUrl)
                        <a href="{{ $siteUrl }}" target="_blank" rel="noopener noreferrer"
                            class="text-xs font-semibold text-slate-500 hover:text-indigo-600 flex items-center gap-1.5 transition py-1 px-2 rounded hover:bg-indigo-50">
                            <i data-feather="external-link" class="w-3.5 h-3.5"></i> Buka Website
                        </a>
                    @else
                        <div></div>
                    @endif

                    <button onclick="openDeleteModal('{{ route('passwords.destroy', $pass->id) }}')"
                        class="text-xs font-semibold text-slate-400 hover:text-red-600 transition flex items-center gap-1.5 py-1 px-2 rounded hover:bg-red-50">
                        <i data-feather="trash-2" class="w-3.5 h-3.5"></i> Hapus
                    </button>
                </div>
            </div>
        @endforeach
    </div>
@endif
