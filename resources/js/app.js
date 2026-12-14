const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

/* ---------- Toast ---------- */
let toastTimer;

function toast(message, type = 'success') {
    const el = $('#toast');
    el.textContent = message;
    el.dataset.type = type;
    el.hidden = false;
    // popover menaruh toast di atas dialog yang sedang terbuka
    if (el.showPopover) {
        if (el.matches(':popover-open')) el.hidePopover();
        el.showPopover();
    }
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        if (el.hidePopover && el.matches(':popover-open')) el.hidePopover();
        el.hidden = true;
    }, type === 'error' ? 5000 : 2500);
}

/* ---------- Request ke server ---------- */
async function api(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
        },
    });
    if (response.status === 419) {
        location.reload();
        throw new Error('expired');
    }
    if (response.status === 401 || response.status === 423) {
        location.href = document.body.dataset.lockedUrl;
        throw new Error('locked');
    }
    return response;
}

/* ---------- PIN ---------- */
function paintPin(input) {
    const cells = input.nextElementSibling.children;
    [...cells].forEach((cell, i) => {
        cell.classList.toggle('on', i < input.value.length);
        cell.classList.toggle('cur', i === Math.min(input.value.length, cells.length - 1));
    });
}

$$('.pin input').forEach(paintPin);

document.addEventListener('input', event => {
    const input = event.target;
    setError(input, '');
    if (!input.closest('.pin')) return;
    input.value = input.value.replace(/\D/g, '');
    paintPin(input);
    if (input.value.length === 6 && input.form.hasAttribute('data-autosubmit')) input.form.requestSubmit();
});

/* ---------- Validasi & kirim form (tanpa pesan bawaan browser) ---------- */
function setError(input, message) {
    const field = input.closest('.field');
    if (!field) return;
    const box = $('.err', field);
    if (box) box.textContent = message;
    field.classList.toggle('has-error', Boolean(message));
    message ? input.setAttribute('aria-invalid', 'true') : input.removeAttribute('aria-invalid');
}

function validate(form) {
    let first = null;
    $$('input', form).forEach(input => {
        if (input.type === 'hidden') return;
        let message = '';
        if (input.validity.valueMissing) message = `${input.dataset.label ?? 'Kolom ini'} wajib diisi.`;
        else if (input.closest('.pin') && input.value && input.value.length !== 6) message = 'PIN harus 6 digit.';
        else if (input.name === 'site_url' && input.value && !/^https?:\/\/\S+$/i.test(input.value)) message = 'URL harus diawali http:// atau https://.';
        if (input.type === 'radio' && !message) return;
        setError(input, message);
        if (message) first ??= input;
    });
    first?.focus();
    return !first;
}

function showServerErrors(form, errors) {
    let first = null;
    for (const [name, messages] of Object.entries(errors)) {
        const input = form.elements[name];
        const el = input instanceof RadioNodeList ? input[0] : input;
        if (el?.closest?.('.field')) {
            setError(el, messages[0]);
            first ??= el;
        } else {
            toast(messages[0], 'error');
        }
    }
    $$('.pin input', form).forEach(input => {
        input.value = '';
        paintPin(input);
    });
    first?.focus();
}

async function download(response) {
    const name = /filename="?([^";]+)/.exec(response.headers.get('Content-Disposition') ?? '')?.[1] ?? 'passkeeper.csv';
    const link = document.createElement('a');
    link.href = URL.createObjectURL(await response.blob());
    link.download = name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
}

document.addEventListener('submit', async event => {
    const form = event.target;
    if (form.getAttribute('aria-busy') === 'true' || !validate(form)) {
        event.preventDefault();
        return;
    }
    const button = event.submitter ?? $('button[type="submit"]', form);
    const busy = on => {
        form.setAttribute('aria-busy', on);
        button?.setAttribute('aria-busy', on);
    };
    busy(true);
    if (!form.hasAttribute('data-ajax')) return;

    event.preventDefault();
    const data = new FormData(form);
    if (event.submitter?.name) data.set(event.submitter.name, event.submitter.value);

    try {
        const response = await api(form.action, { method: 'POST', body: data });
        if (response.status === 422) {
            showServerErrors(form, (await response.json()).errors);
        } else if (!response.ok) {
            throw new Error(response.status);
        } else if (response.headers.get('Content-Type')?.includes('text/csv')) {
            await download(response);
            form.closest('dialog')?.close();
            toast('File CSV diunduh.');
        } else {
            location.assign((await response.json()).redirect);
            return;
        }
    } catch (error) {
        if (!['locked', 'expired'].includes(error.message)) toast('Gagal terhubung ke server. Coba lagi.', 'error');
    }
    busy(false);
});

// Kembali lewat tombol Back: jangan tampilkan halaman lama atau tombol yang masih "sibuk"
window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
});

/* ---------- Dialog ---------- */
function openDialog(id) {
    const dialog = document.getElementById(id);
    if (!dialog.open) dialog.showModal();
    return dialog;
}

function resetForm(form) {
    form.reset();
    $$('input', form).forEach(input => {
        setError(input, '');
        if (input.closest('.pin')) paintPin(input);
    });
}

$$('dialog').forEach(dialog => {
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const box = dialog.getBoundingClientRect();
        const inside = event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;
        if (!inside) dialog.close();
    });
});

const flash = $('#flash');
if (flash) toast(flash.dataset.message, flash.dataset.type);

if ($('#vault')) startVault();

/* ================= Brankas ================= */
function startVault() {
    const body = document.body;
    const rows = $$('.row');
    const owners = $$('.owner[data-owner]');
    const chips = $$('.chip[data-category]');
    const search = $('#search');
    const picked = new Set();
    const ownerName = key => owners.find(o => o.dataset.owner === key)?.dataset.name ?? 'Saya';
    const state = {
        owner: $('.owner[aria-pressed="true"]').dataset.owner,
        category: $('.chip[aria-pressed="true"]').dataset.category,
        target: null,
        current: null,
    };

    /* ----- Saring di browser: pindah tab dan mencari tidak perlu ke server ----- */
    function render() {
        const query = search.value.trim().toLowerCase();
        const matches = (row, anyOwner = false) =>
            (anyOwner || state.owner === 'all' || row.dataset.owner === state.owner) &&
            (state.category === 'Semua' || row.dataset.category === state.category) &&
            (!query || row.dataset.search.includes(query));

        let shown = 0;
        rows.forEach(row => {
            row.hidden = !matches(row);
            if (!row.hidden) shown++;
        });

        const single = !['me', 'all'].includes(state.owner);
        const filtered = Boolean(query) || state.category !== 'Semua';
        owners.forEach(o => o.setAttribute('aria-pressed', o.dataset.owner === state.owner));
        chips.forEach(c => c.setAttribute('aria-pressed', c.dataset.category === state.category));
        $('#ownerTitle').textContent = ownerName(state.owner);
        $('#ownerCount').textContent = `${shown} password`;
        $('#ownerEdit').hidden = !single;
        $('#clearSearch').hidden = !query;
        $('#rows').hidden = shown === 0;
        $('#pickToggle')?.toggleAttribute('hidden', shown === 0);
        body.classList.toggle('show-owner', state.owner === 'all');

        const empty = $('#empty');
        empty.hidden = shown > 0;
        if (!shown) {
            const elsewhere = filtered && state.owner !== 'all' ? rows.filter(row => matches(row, true)).length : 0;
            const canMove = single && !filtered && rows.some(row => row.dataset.owner === 'me');
            $('#emptyTitle').textContent = filtered ? 'Tidak ada yang cocok' : single ? `Belum ada password milik ${ownerName(state.owner)}` : 'Brankas masih kosong';
            $('#emptyText').textContent = elsewhere
                ? `Ada ${elsewhere} yang cocok di tab lain.`
                : filtered ? 'Coba kata lain, atau hapus filternya.' : canMove ? 'Pindahkan yang sudah tersimpan, atau tambah yang baru.' : 'Tambah password pertama untuk mulai.';
            $('#emptyMove').hidden = !canMove;
            $('#emptyAll').hidden = !elsewhere;
            $('#emptyReset').hidden = !filtered;
        }

        const url = new URL(location.href);
        url.search = '';
        if (state.owner !== 'me') url.searchParams.set('person', state.owner);
        if (state.category !== 'Semua') url.searchParams.set('category', state.category);
        history.replaceState(null, '', url);
    }

    /* ----- Password ----- */
    async function secret(id) {
        const response = await api(`/passwords/${id}/decrypt`);
        if (!response.ok) throw new Error(response.status);
        return (await response.json()).raw_password;
    }

    async function copySecret(id) {
        // Safari hanya mengizinkan salin kalau dimulai langsung dari klik
        if (window.ClipboardItem && navigator.clipboard?.write) {
            const text = secret(id);
            try {
                await navigator.clipboard.write([new ClipboardItem({ 'text/plain': text.then(t => new Blob([t], { type: 'text/plain' })) })]);
                return;
            } catch {
                await navigator.clipboard.writeText(await text);
                return;
            }
        }
        await navigator.clipboard.writeText(await secret(id));
    }

    const attempt = async (job, success) => {
        try {
            await job();
            if (success) toast(success);
        } catch (error) {
            if (!['locked', 'expired'].includes(error.message)) toast('Gagal. Coba lagi.', 'error');
        }
    };

    /* ----- Panel detail ----- */
    let hideTimer;

    function hideSecret() {
        clearTimeout(hideTimer);
        $('#detailPassword').textContent = '••••••••••••';
        const button = $('[data-action="reveal"]');
        button.setAttribute('aria-pressed', 'false');
        button.setAttribute('aria-label', 'Lihat password');
        $('[data-on]', button).hidden = true;
        $('[data-off]', button).hidden = false;
    }

    async function reveal(button) {
        if (button.getAttribute('aria-pressed') === 'true') return hideSecret();
        const row = state.current;
        const text = await secret(row.dataset.id);
        if (state.current !== row || !$('#detail').open) return;
        $('#detailPassword').textContent = text;
        button.setAttribute('aria-pressed', 'true');
        button.setAttribute('aria-label', 'Sembunyikan password');
        $('[data-on]', button).hidden = false;
        $('[data-off]', button).hidden = true;
        hideTimer = setTimeout(hideSecret, 30000);
    }

    function openDetail(row) {
        state.current = row;
        hideSecret();
        const { site, username, url, category, owner, fav } = row.dataset;
        $('#detailName').textContent = site;
        $('#detailUser').textContent = username;
        $('#detailCategory').textContent = category;
        $('#detailOwner').textContent = ownerName(owner);
        $('#detailSite').hidden = !url;
        $('#detailUrl').textContent = url.replace(/^https?:\/\//i, '').replace(/\/$/, '');
        url ? $('#detailOpen').setAttribute('href', url) : $('#detailOpen').removeAttribute('href');
        $('#detailStar').setAttribute('aria-pressed', fav === '1');
        $('#detailAvatar').replaceChildren($('.avatar', row).cloneNode(true));
        openDialog('detail');
    }

    $('#detail').addEventListener('close', hideSecret);

    async function toggleStar() {
        const row = state.current;
        const paint = on => {
            row.dataset.fav = on ? '1' : '0';
            $('.row-fav', row).hidden = !on;
            $('#detailStar').setAttribute('aria-pressed', on);
        };
        const before = row.dataset.fav === '1';
        paint(!before);
        await attempt(async () => {
            const response = await api(`/passwords/${row.dataset.id}/favorite`, { method: 'PATCH' });
            if (!response.ok) {
                paint(before);
                throw new Error(response.status);
            }
        });
    }

    /* ----- Form tambah / edit ----- */
    function check(form, name, value) {
        $$(`input[name="${name}"]`, form).forEach(input => (input.checked = input.value === value));
    }

    function openPasswordForm(row = null) {
        const form = $('#passwordForm');
        resetForm(form);
        form.action = row ? `/passwords/${row.dataset.id}` : form.dataset.store;
        form.elements._method.value = row ? 'PUT' : 'POST';
        $('#passwordTitle').textContent = row ? 'Edit password' : 'Tambah password';
        const owner = row ? row.dataset.owner : state.owner === 'all' ? 'me' : state.owner;
        check(form, 'person_id', owner === 'me' ? '' : owner);
        check(form, 'category', row ? row.dataset.category : state.category === 'Semua' ? 'Lainnya' : state.category);
        const password = form.elements.password;
        password.required = !row;
        password.placeholder = row ? 'Kosongkan jika tidak berubah' : '';
        setPeek(password, false);
        if (row) {
            form.elements.site_name.value = row.dataset.site;
            form.elements.username.value = row.dataset.username;
            form.elements.site_url.value = row.dataset.url;
            $('#detail').close();
        }
        openDialog('passwordDialog');
        form.elements.site_name.focus();
    }

    function setPeek(input, on) {
        input.type = on ? 'text' : 'password';
        const button = $('[data-action="peek"]');
        button.setAttribute('aria-label', on ? 'Sembunyikan password' : 'Lihat password');
        $('[data-on]', button).hidden = !on;
        $('[data-off]', button).hidden = on;
    }

    /* ----- Orang ----- */
    function openPersonForm(id = null) {
        const form = $('#personForm');
        resetForm(form);
        form.action = id ? `/people/${id}` : '/people';
        form.elements._method.value = id ? 'PUT' : 'POST';
        $('#personTitle').textContent = id ? 'Ubah nama' : 'Tambah orang';
        if (id) form.elements.name.value = ownerName(id);
        const remove = $('#personDelete');
        remove.hidden = !id;
        remove.action = `/people/${id}`;
        openDialog('personDialog');
        form.elements.name.focus();
    }

    /* ----- Pilih & pindahkan ----- */
    function paintPicked() {
        rows.forEach(row => {
            const on = picked.has(row.dataset.id);
            row.classList.toggle('picked', on);
            const main = $('.row-main', row);
            body.classList.contains('selecting') ? main.setAttribute('aria-pressed', on) : main.removeAttribute('aria-pressed');
        });
        const visible = rows.filter(row => !row.hidden);
        $('#moveCount').textContent = `${picked.size} dipilih`;
        $('#moveGo').disabled = picked.size === 0;
        $('#moveGo').textContent = state.target ? `Pindahkan ke ${ownerName(state.target)}` : 'Pindahkan ke…';
        $('#pickAll').textContent = visible.length && visible.every(row => picked.has(row.dataset.id)) ? 'Batalkan semua' : 'Pilih semua';
    }

    function setSelecting(on, target = null) {
        picked.clear();
        state.target = target;
        body.classList.toggle('selecting', on);
        $('#movebar').hidden = !on;
        paintPicked();
    }

    function go() {
        $('#moveIds').replaceChildren(...[...picked].map(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            return input;
        }));
        const form = $('#moveForm');
        $$('button[name="person_id"]', form).forEach(b => {
            const key = b.value || 'me';
            b.hidden = key === state.owner;
        });
        if (state.target) $(`button[name="person_id"][value="${state.target}"]`, form).click();
        else openDialog('moveDialog');
    }

    /* ----- Semua klik lewat satu pintu ----- */
    const actions = {
        owner: el => {
            state.owner = el.dataset.owner;
            if (body.classList.contains('selecting')) setSelecting(false);
            render();
            el.scrollIntoView({ block: 'nearest', inline: 'center' });
            scrollTo({ top: 0 });
        },
        category: el => {
            state.category = el.dataset.category;
            render();
        },
        'clear-search': () => {
            search.value = '';
            render();
            search.focus();
        },
        reset: () => {
            search.value = '';
            state.category = 'Semua';
            render();
        },
        'search-all': () => {
            state.owner = 'all';
            render();
        },
        row: el => {
            const row = el.closest('.row');
            if (!body.classList.contains('selecting')) return openDetail(row);
            picked.has(row.dataset.id) ? picked.delete(row.dataset.id) : picked.add(row.dataset.id);
            paintPicked();
        },
        'copy-user': el => {
            const row = el.closest('.row') ?? state.current;
            attempt(() => navigator.clipboard.writeText(row.dataset.username), 'Username disalin.');
        },
        'copy-password': el => {
            const row = el.closest('.row') ?? state.current;
            attempt(() => copySecret(row.dataset.id), 'Password disalin.');
        },
        reveal: el => attempt(() => reveal(el)),
        star: toggleStar,
        add: () => openPasswordForm(),
        edit: () => openPasswordForm(state.current),
        peek: () => {
            const input = $('#password');
            setPeek(input, input.type === 'password');
        },
        'ask-delete': () => {
            $('#deleteForm').action = `/passwords/${state.current.dataset.id}`;
            $('#deleteName').textContent = state.current.dataset.site;
            $('#detail').close();
            openDialog('deleteDialog');
        },
        'ask-unlink': el => {
            const form = $('#unlinkForm');
            resetForm(form);
            form.action = el.dataset.url;
            $('#unlinkEmail').textContent = el.dataset.email;
            $('#settings').close();
            openDialog('unlinkDialog');
        },
        'ask-export': () => {
            resetForm($('#exportForm'));
            $('#settings').close();
            openDialog('exportDialog');
        },
        settings: () => openDialog('settings'),
        'person-add': () => openPersonForm(),
        'person-edit': () => openPersonForm(state.owner),
        pick: () => setSelecting(true),
        'pick-cancel': () => setSelecting(false),
        'pick-all': () => {
            const visible = rows.filter(row => !row.hidden).map(row => row.dataset.id);
            const all = visible.every(id => picked.has(id));
            visible.forEach(id => (all ? picked.delete(id) : picked.add(id)));
            paintPicked();
        },
        'move-here': () => {
            const target = state.owner;
            state.owner = 'me';
            state.category = 'Semua';
            render();
            setSelecting(true, target);
        },
        'move-go': go,
        close: el => el.closest('dialog').close(),
    };

    document.addEventListener('click', event => {
        const el = event.target.closest('[data-action]');
        if (el) actions[el.dataset.action]?.(el);
    });

    search.addEventListener('input', render);
    document.addEventListener('keydown', event => {
        if (event.key === '/' && !event.target.matches('input') && !$('dialog[open]')) {
            event.preventDefault();
            search.focus();
        }
        if (event.key === 'Escape' && !$('dialog[open]') && body.classList.contains('selecting')) setSelecting(false);
    });

    // Huruf awal tetap terlihat sampai ikon situs benar-benar termuat
    $$('.avatar img').forEach(img => {
        const ready = () => img.classList.add('ready');
        img.complete && img.naturalWidth ? ready() : img.addEventListener('load', ready);
    });

    render();
    startAutoLock();
}

/* ---------- Kunci otomatis ---------- */
// Aktivitas dibagi antar tab lewat localStorage. Server juga mengunci sendiri.
function startAutoLock() {
    const limit = Number(document.body.dataset.idleMs);
    const key = 'passkeeper-last-active';
    let last = Date.now();
    let pinged = Date.now();
    let locking = false;

    const save = () => {
        try {
            localStorage.setItem(key, last);
        } catch {}
    };
    const latest = () => {
        try {
            return Math.max(last, Number(localStorage.getItem(key)) || 0);
        } catch {
            return last;
        }
    };
    const check = () => {
        if (locking || Date.now() - latest() < limit) return locking;
        locking = true;
        document.body.hidden = true;
        $('#lockForm').submit();
        return true;
    };
    const active = () => {
        if (check() || Date.now() - last < 1000) return;
        last = Date.now();
        save();
        if (last - pinged > 60000) {
            pinged = last;
            api(document.body.dataset.keepAliveUrl, { method: 'POST' }).catch(() => {});
        }
    };

    save();
    ['pointerdown', 'pointermove', 'keydown', 'scroll', 'touchstart'].forEach(name => window.addEventListener(name, active, { passive: true }));
    document.addEventListener('visibilitychange', check);
    setInterval(check, 5000);
}
