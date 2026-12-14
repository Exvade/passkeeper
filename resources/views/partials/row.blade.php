@php
    // Hanya http/https, dan hanya nama domain yang dikirim untuk mengambil ikon
    $url = preg_match('#^https?://#i', (string) $pass->site_url) ? $pass->site_url : '';
    $host = $url ? parse_url($url, PHP_URL_HOST) : null;
    $owner = (string) ($pass->person_id ?? 'me');
    $visible = ($person === 'all' || $person === $owner) && ($category === 'Semua' || $category === $pass->category);
@endphp
<li class="row" data-id="{{ $pass->id }}" data-owner="{{ $owner }}" data-category="{{ $pass->category }}"
    data-fav="{{ $pass->is_favorite ? 1 : 0 }}" data-site="{{ $pass->site_name }}" data-username="{{ $pass->username }}"
    data-url="{{ $url }}" data-search="{{ mb_strtolower($pass->site_name . ' ' . $pass->username . ' ' . $host) }}"
    @if (!$visible) hidden @endif>
    <span class="tick"><x-icon name="check" /></span>
    <button type="button" class="row-main" data-action="row">
        <span class="avatar tone-{{ crc32($pass->site_name) % 5 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($pass->site_name, 0, 1)) }}@if ($host)<img src="https://www.google.com/s2/favicons?domain={{ urlencode($host) }}&sz=64" alt="" width="44" height="44" loading="lazy" decoding="async" referrerpolicy="no-referrer">@endif</span>
        <span class="min-w-0 flex-1">
            <span class="flex items-center gap-2">
                <span class="font-semibold truncate">{{ $pass->site_name }}</span>
                <span class="row-fav text-brass" @if (!$pass->is_favorite) hidden @endif><x-icon name="star" class="icon w-4! h-4! fill-brass-soft!" /><span class="sr-only">Favorit</span></span>
            </span>
            <span class="flex items-center gap-2 mt-0.5 text-sm text-muted">
                <span class="truncate">{{ $pass->username }}</span>
                <span class="row-owner tag">{{ $names[$owner] }}</span>
            </span>
        </span>
    </button>
    <div class="row-actions">
        <button type="button" class="icon-btn max-sm:hidden" data-action="copy-user" data-tip="Salin username" aria-label="Salin username {{ $pass->site_name }}"><x-icon name="user" /></button>
        <button type="button" class="icon-btn" data-action="copy-password" data-tip="Salin password" aria-label="Salin password {{ $pass->site_name }}"><x-icon name="copy" /></button>
    </div>
</li>
