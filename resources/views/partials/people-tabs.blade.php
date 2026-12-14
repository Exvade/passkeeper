{{-- Tab pemilik: Saya, orang lain, Semua --}}
@php
    $tabs = collect([['key' => 'me', 'name' => 'Saya', 'count' => $mineCount]])->concat(
        $people->map(fn($p) => ['key' => (string) $p->id, 'name' => $p->name, 'count' => $p->passwords_count]),
    );
    if ($people->isNotEmpty()) {
        $tabs->push(['key' => 'all', 'name' => 'Semua', 'count' => $mineCount + $people->sum('passwords_count')]);
    }
@endphp
<div class="flex items-center gap-1 overflow-x-auto no-scrollbar border-b border-slate-200 mb-5">
    @foreach ($tabs as $tab)
        @php $active = $person === $tab['key']; @endphp
        <a href="{{ route('dashboard', ['person' => $tab['key']]) }}" @if ($active) aria-current="page" @endif
            class="flex items-center gap-2 px-4 py-3 text-sm font-semibold whitespace-nowrap border-b-2 -mb-px transition {{ $active ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            {{ $tab['name'] }}
            <span
                class="text-xs px-2 py-0.5 rounded-full {{ $active ? 'bg-indigo-50 text-indigo-600' : 'bg-slate-100 text-slate-500' }}">{{ $tab['count'] }}</span>
        </a>
    @endforeach
    <button type="button" onclick="openPersonModal()"
        class="flex items-center gap-1.5 px-4 py-3 text-sm font-semibold whitespace-nowrap text-slate-500 hover:text-indigo-600 transition">
        <i data-feather="user-plus" class="w-4 h-4"></i> Tambah orang
    </button>
</div>
