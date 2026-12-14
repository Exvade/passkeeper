@props(['title'])
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $attributes->get('theme', '#365a9f') }}">
    <meta property="og:title" content="PassKeeper - Brankas Password">
    <meta property="og:description" content="Simpan password Anda dan keluarga dalam satu brankas.">
    <meta property="og:image" content="{{ asset('passkeeper-logo.png') }}">
    <meta property="og:type" content="website">
    <title>{{ $title }} - PassKeeper</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ Vite::asset('resources/fonts/jakarta.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body {{ $attributes->except('theme') }}>
    @include('partials.icons')
    {{ $slot }}
    @if (session('error') || session('success'))
        <div id="flash" data-type="{{ session('error') ? 'error' : 'success' }}"
            data-message="{{ session('error') ?? session('success') }}" hidden></div>
    @endif
    <div id="toast" class="toast" popover="manual" role="status" hidden></div>
</body>

</html>
