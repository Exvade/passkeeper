{{-- MODAL TAMBAH / UBAH ORANG --}}
<div id="personModalOverlay" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/20 backdrop-blur-sm" onclick="closePersonModal()"></div>
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="bg-white w-full max-w-sm p-6 rounded-3xl shadow-2xl relative">
            <h3 id="personTitle" class="text-lg font-bold text-slate-800">Tambah Orang</h3>
            <p class="text-sm text-slate-500 mt-1">Password-nya punya tab sendiri, terpisah dari milik Anda.</p>

            <form id="personForm" method="POST" class="mt-5">
                @csrf
                <input type="hidden" name="_method" id="personMethod" value="POST">
                <label for="personName"
                    class="block text-xs font-bold text-slate-500 mb-1.5 uppercase tracking-wider">Nama</label>
                <input type="text" id="personName" name="name" maxlength="50" required autocomplete="off"
                    placeholder="Misal: Ibu"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-slate-700 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none">
                <div class="flex gap-3 mt-5">
                    <button type="button" onclick="closePersonModal()"
                        class="w-full bg-white border border-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl hover:bg-slate-50">Batal</button>
                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-xl shadow-lg shadow-indigo-600/20">Simpan</button>
                </div>
            </form>

            @if ($currentPerson)
                <form id="personDelete" action="{{ route('people.destroy', $currentPerson->id) }}" method="POST"
                    class="mt-5 pt-4 border-t border-slate-100 text-center">
                    @csrf @method('DELETE')
                    <button class="text-sm font-semibold text-red-500 hover:text-red-600 hover:underline">Hapus
                        {{ $currentPerson->name }}</button>
                    <p class="text-xs text-slate-400 mt-1">Password-nya tidak ikut terhapus, tapi pindah ke tab Saya.</p>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- BAR MODE PILIH --}}
@if ($people->isNotEmpty())
    <form id="moveBar" action="{{ route('passwords.move') }}" method="POST"
        class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-[0_-8px_30px_rgba(0,0,0,0.08)] hidden">
        @csrf @method('PATCH')
        <div id="moveIds"></div>
        <div
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center justify-between sm:justify-start gap-4 text-sm">
                <span class="font-bold text-slate-800"><span id="moveCount">0</span> dipilih</span>
                <button type="button" onclick="toggleSelectAll()" id="selectAllBtn"
                    class="font-semibold text-indigo-600 hover:underline">Pilih semua</button>
            </div>
            <div class="flex items-center gap-2">
                <label for="moveTarget" class="sr-only">Pindahkan ke</label>
                <select id="moveTarget" name="person_id"
                    class="flex-1 sm:w-48 min-w-0 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500">
                    @if ($person !== 'me')
                        <option value="">Saya</option>
                    @endif
                    @foreach ($people as $p)
                        @if ($person !== (string) $p->id)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endif
                    @endforeach
                </select>
                <button type="submit" id="moveSubmit" disabled
                    class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-semibold px-4 py-2.5 rounded-xl">Pindahkan</button>
                <button type="button" onclick="stopSelecting()"
                    class="text-sm font-semibold text-slate-500 hover:text-slate-800 px-2 py-2.5">Batal</button>
            </div>
        </div>
    </form>
@endif

<script>
    // --- TAMBAH / UBAH ORANG ---
    function openPersonModal(id = null, name = '') {
        const del = document.getElementById('personDelete');
        document.getElementById('personTitle').innerText = id ? 'Ubah Nama' : 'Tambah Orang';
        document.getElementById('personForm').action = id ? `/people/${id}` : '/people';
        document.getElementById('personMethod').value = id ? 'PUT' : 'POST';
        document.getElementById('personName').value = name;
        if (del) del.classList.toggle('hidden', !id);
        document.getElementById('personModalOverlay').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        document.getElementById('personName').focus();
    }

    function closePersonModal() {
        document.getElementById('personModalOverlay').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    // --- MODE PILIH & PINDAHKAN ---
    const selectedIds = new Set();
    const moveBar = document.getElementById('moveBar');

    function selectBoxes() {
        return [...document.querySelectorAll('.select-box')];
    }

    function startSelecting(target = null) {
        if (!moveBar) return;
        document.body.classList.add('selecting');
        moveBar.classList.remove('hidden');
        if (target) document.getElementById('moveTarget').value = target;
        applySelection();
    }

    function stopSelecting() {
        selectedIds.clear();
        document.body.classList.remove('selecting');
        moveBar.classList.add('hidden');
        applySelection();
    }

    function toggleSelect(box) {
        box.checked ? selectedIds.add(box.value) : selectedIds.delete(box.value);
        applySelection();
    }

    function toggleSelectAll() {
        const boxes = selectBoxes();
        const all = boxes.every(b => selectedIds.has(b.value));
        boxes.forEach(b => all ? selectedIds.delete(b.value) : selectedIds.add(b.value));
        applySelection();
    }

    // Juga dipanggil setelah pencarian, supaya pilihan tidak hilang
    function applySelection() {
        if (!moveBar) return;
        const boxes = selectBoxes();
        boxes.forEach(b => b.checked = selectedIds.has(b.value));
        document.getElementById('moveCount').innerText = selectedIds.size;
        document.getElementById('moveSubmit').disabled = selectedIds.size === 0;
        document.getElementById('selectAllBtn').innerText =
            boxes.length && boxes.every(b => b.checked) ? 'Batalkan semua' : 'Pilih semua';
    }

    if (moveBar) {
        moveBar.addEventListener('submit', () => {
            document.getElementById('moveIds').replaceChildren(...[...selectedIds].map(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                return input;
            }));
        });

        const params = new URLSearchParams(window.location.search);
        if (params.has('move_to')) startSelecting(params.get('move_to'));
    }
</script>
