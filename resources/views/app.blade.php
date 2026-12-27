<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title inertia>{{ $site['school_name_bn'] }}</title>

    {{-- PWA / native-app feel --}}
    <link rel="manifest" href="/manifest.webmanifest">
    @php
        $saasFavicon = \App\Services\SaasContent::all()['favicon_url'] ?? '';
        $siteFavicon = ($site['favicon_url'] ?? '') !== '/icons/icon.svg' ? ($site['favicon_url'] ?? '') : '';
        $faviconUrl = $saasFavicon ?: $siteFavicon;
    @endphp
    @if ($faviconUrl)
        @php
            $versionedFavicon = str_contains($faviconUrl, '?') ? $faviconUrl : $faviconUrl.'?v='.md5($faviconUrl);
        @endphp
        <link rel="icon" href="{{ $versionedFavicon }}">
        <link rel="shortcut icon" href="{{ $versionedFavicon }}">
    @endif
    <link rel="apple-touch-icon" href="{{ $site['pwa_icon_url'] }}">
    <meta name="theme-color" content="#f6f7fb" id="theme-color">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $site['pwa_name'] }}">
    <meta name="format-detection" content="telephone=no">

    {{-- Apply the saved theme before first paint to avoid a light/dark flash --}}
    <script>
        (function () {
            try {
                var mode = localStorage.getItem('nexus:theme') || @js($site['theme']);
                var dark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
                document.getElementById('theme-color').setAttribute('content', dark ? '#0b0f1a' : '#f6f7fb');
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="font-sans antialiased">
    @inertia
</body>
</html>
