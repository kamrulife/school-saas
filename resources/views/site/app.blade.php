@php
    $web = $sd->web;
    $favicon = $sd->faviconUrl() ?: asset('icons/icon.svg');
    $css = fn (string $file) => asset($file).'?v='.@filemtime(public_path($file));
    $seo = $page['props']['seo'] ?? [];
    $seoTitle = $seo['title'] ?? $web->schoolName();
    $theme2 = ($page['props']['web']['design'] ?? '1') === '2';
    $theme3 = ($page['props']['web']['design'] ?? '1') === '3';
    $theme4 = ($page['props']['web']['design'] ?? '1') === '4';
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ $seoTitle }}</title>
    @if (!empty($seo['description']))
        <meta name="description" content="{{ $seo['description'] }}">
    @endif
    @if (!empty($seo['keywords']))
        <meta name="keywords" content="{{ $seo['keywords'] }}">
    @endif
    <meta name="robots" content="index, follow">
    @if (!empty($seo['google_verification']))
        <meta name="google-site-verification" content="{{ $seo['google_verification'] }}">
    @endif
    <link rel="canonical" href="{{ $seo['url'] ?? url()->current() }}">
    <meta property="og:site_name" content="{{ $seo['site_name'] ?? $web->schoolName() }}">
    <meta property="og:locale" content="bn_BD">
    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $seo['og_title'] ?? $seoTitle }}">
    @if (!empty($seo['og_description']))
        <meta property="og:description" content="{{ $seo['og_description'] }}">
    @endif
    @if (!empty($seo['og_image']))
        <meta property="og:image" content="{{ $seo['og_image'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $seo['og_image'] }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta property="og:url" content="{{ $seo['url'] ?? url()->current() }}">
    <meta name="twitter:title" content="{{ $seo['og_title'] ?? $seoTitle }}">
    @if (!empty($seo['og_description']))
        <meta name="twitter:description" content="{{ $seo['og_description'] }}">
    @endif
    @if (($seo['url'] ?? '') === url('/'))
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'School',
            'name' => $web->schoolName(),
            'url' => url('/'),
            'telephone' => $web->get('web_phone') ?: null,
            'email' => $web->get('web_email') ?: null,
            'address' => $web->get('web_address') ?: null,
            'image' => $seo['og_image'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    <meta name="website-shell" content="1">
    <link rel="icon" href="{{ $favicon }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@500;600;700&display=swap">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ app(\App\Services\SiteSettings::class)->pwaIconUrl(180) }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ app(\App\Services\SiteSettings::class)->pwaName() }}">
    @if ($theme2)
        @foreach (['base', 'skeleton', 'style', 'meganizr', 'flaticon', 'style2', 'jquery.fancybox.min', 'all', 'responsiveslides', 'responsive', 'accessibility'] as $sheet)
            <link rel="stylesheet" href="{{ $css('site/theme2/assets/css/'.$sheet.'.css') }}">
        @endforeach
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
        <link rel="stylesheet" href="{{ $css('site/theme2/theme.css') }}">
        <script src="{{ asset('site/theme2/assets/js/jquery-1.11.1.min.js') }}"></script>
        <script src="{{ asset('site/theme2/assets/js/responsiveslides.min.js') }}"></script>
    @elseif ($theme3)
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
        @foreach (['bootstrap.min55e2.css', 'custom55e2.css', 'navstylechange55e2.css', 'youtube55e2.css', 'course55e2.css', 'owl.carousel55e2.css'] as $sheet)
            <link rel="stylesheet" href="{{ $css('site/theme3/assets/website-design-assets/css/'.$sheet) }}">
        @endforeach
        <link rel="stylesheet" href="{{ $css('site/theme3/style55e2.css') }}">
        <link rel="stylesheet" href="{{ $css('site/css/theme3-page.css') }}">
        <link rel="stylesheet" href="{{ $css('site/css/theme3.css') }}">
    @elseif ($theme4)
        @php
            $t4Primary = $page['props']['web']['t4']['primary'] ?? '#051939';
            $t4Accent = $page['props']['web']['t4']['accent'] ?? '#800505';
        @endphp
        {{-- Same stack order as school2.creativedesign.com.bd/index.html --}}
        <link rel="stylesheet" href="{{ $css('site/theme4/style8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/bootstrap.min8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/line-awesome.min8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/animate8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/stellarnav8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/magnific-popup8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/owl.carousel.min8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/assets/css/responsive8a548a548a54.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/css/bootstrap.min.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/vendor/font-awesome/css/all.min.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/plugins/animate.min.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/css/responsive.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/css/owl.carousel.min.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/plugins/magnific-popup/magnific-popup.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/frontend/css/style.css') }}">
        <link rel="stylesheet" href="{{ $css('site/theme4/theme.css') }}">
        <script>
            document.documentElement.style.setProperty('--thm-primary', @json($t4Primary));
            document.documentElement.style.setProperty('--thm-hover', '#000000');
            document.documentElement.style.setProperty('--thm-text', '');
            document.documentElement.style.setProperty('--thm-secondary-text', '');
            document.documentElement.style.setProperty('--thm-footer-text', '');
            document.documentElement.style.setProperty('--thm-radius', '0');
            document.documentElement.style.setProperty('--t4-primary', @json($t4Primary));
            document.documentElement.style.setProperty('--t4-accent', @json($t4Accent));
        </script>
        <script src="{{ asset('site/theme4/js/jquery/jquery.minf43bf43bf43b.js') }}"></script>
        <script src="{{ asset('site/theme4/js/jquery/jquery-migrate.min558955895589.js') }}"></script>
        <script src="{{ asset('site/theme4/assets/js/bootstrap.bundle.min8a548a548a54.js') }}"></script>
        <script src="{{ asset('site/theme4/assets/js/stellarnav.min8a548a548a54.js') }}"></script>
        <script src="{{ asset('site/theme4/assets/js/owl.carousel.min8a548a548a54.js') }}"></script>
        <script src="{{ asset('site/theme4/assets/js/jquery.magnific-popup.min8a548a548a54.js') }}"></script>
        {{-- main.js skipped: Vue mounts home carousels after SPA hydration --}}
    @else
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link id="bootstrap-css" rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" media="{{ request()->routeIs('site.home') ? 'not all' : 'all' }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css">
    <link rel="stylesheet" href="{{ $css('site/css/style.css') }}">
    <style>
        {!! $web->cssVariables() !!}
        body.theme-1, body.theme-1 :not(i):not(.fa):not([class^="fa-"]):not([class*=" fa-"]) {
            font-family: "Hind Siliguri", "Noto Sans Bengali", sans-serif !important;
        }
        body { color: var(--web-text); background-color: var(--web-body-bg); }
        li.nav-item a#home svg path { fill: var(--web-menu-text); }
        .breaking_news, .accordionItem h3, .cal_event, .cal_event h3, .student-corner h3, .teacher-corner h3, .download-corner h3,
        .dropbox h3, .massage h3, .importent_links h3, .btn-primary, .teacher-corner, .dropbox,
        .isotope .isotope-item:hover .portfolio-detail, .portfolio .image-overlay a span, .galAlbum li a:hover .galName, .btn-success,
        .course-btn a, .notice-category .widget-title, .notice-category .menu li::before, .panel-body .btn-info, .notic_board_title {
            border-color: var(--web-primary); background-color: var(--web-primary); background: var(--web-primary);
        }
        .student-corner, .teacher-corner, .dropbox, .notice-category .menu li:hover a, .notice-category .menu li.active a { border-color: var(--web-primary); }
        .sec-title, .course-title a, .notice-category .menu li:hover a, .notice-category .menu li.active a, .notice-category .menu li a::after,
        .news-item a, .event-item .title a, .event-item .read-more, td.n-content a, td.n-redmore a, .panel-body em { color: var(--web-primary); }
        .quickSection { background: var(--web-primary); }
        .markermenu ul li a { color: var(--web-menu-text); border-bottom-color: #b5b5b5; }
        .submenu { background: var(--web-submenu-bg); }
        .submenu li a { color: var(--web-submenu-text) !important; }
        .submenu li a:hover { color: #fff !important; }
        .markermenu ul li a:hover { background-color: var(--web-primary-dark); }
        .markermenu .submenu li a:hover,
        .desktop-header-menu-section .markermenu .submenu li a:hover,
        .contentLeftMain .markermenu .submenu li a:hover { background-color: var(--web-primary) !important; color: #fff !important; }
        .home-label { display: none; }
        .desk ul li.nav-item > a#home { display: inline-flex !important; align-items: center; gap: 5px; background: var(--web-home-bg) !important; color: #fff !important; font-weight: bold; padding-right: 10px !important; }
        .desk ul li.nav-item > a#home:hover { filter: brightness(1.15); }
        .desk ul li.nav-item > a#home span { display: inline-flex; align-items: center; color: #fff !important; }
        .desk ul li.nav-item > a#home svg { width: 16px; height: 16px; }
        .desk ul li.nav-item > a#home svg path { fill: #fff !important; }
        .mobile-header-menu-section .markermenu .submenu li a:hover { background-color: #f3f8f9 !important; color: var(--web-primary) !important; }
        .noticeBar { background: var(--web-ticker-bg); }
        .noticeBar marquee a { color: var(--web-ticker-text) !important; }
        .contentOne { background: var(--web-title-bg); }
        .prefooterArea { background: var(--web-footer-bg); }
        .prefooterArea, .prefooterArea h2, .prefooterArea li, #bodylowerRightPan ul li a { color: var(--web-footer-text); }
        .footerArea { background: var(--web-copyright-bg); color: var(--web-copyright-text); }
        @media (min-width: 900px) { .desk ul li a { padding-left: 10px !important; } }
    </style>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js" defer></script>
    @vite('resources/js/site.js')
    @inertiaHead
</head>
<body class="{{ $theme2 ? 'hi-tech-it theme-2' : ($theme3 ? 'theme-3' : ($theme4 ? 'theme-4' : 'theme-1')) }}">
    @inertia
</body>
</html>
