@php($seo = $page['props']['seo'] ?? [])
@php($area = $page['props']['area'] ?? 'public')
@php($themes = app(\App\Domain\Theme\ThemeManager::class))
@php($me = auth('web')->user() ?? auth('influencer')->user())
@php($accent = $me && preg_match('/^#[0-9a-f]{6}$/i', (string) $me->accent) ? $me->accent : null)
@php($cookieMode = in_array(request()->cookie('kuyoto_theme'), ['light', 'dark', 'system']) ? request()->cookie('kuyoto_theme') : null)
@php($ui = \App\Http\Middleware\HandleInertiaRequests::ui())
@php($mode = $cookieMode ?? ($me && in_array($me->theme, ['light', 'dark', 'system']) ? $me->theme : $themes->defaultMode()))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'hing' ? 'hi-Latn' : str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $mode === 'light' ? 'light' : 'dark' }}" data-area="{{ $area }}" data-cards="{{ $ui['cards'] }}" data-buttons="{{ $ui['buttons'] }}" data-radius="{{ $ui['radius'] }}" data-motion="{{ $ui['motion'] }}" data-logo-motion="{{ $ui['logo_motion'] ? 'on' : 'off' }}" data-texture="{{ $ui['texture'] ? 'on' : 'off' }}"@if($accent) style="--brand: {{ hexdec(substr($accent, 1, 2)) }} {{ hexdec(substr($accent, 3, 2)) }} {{ hexdec(substr($accent, 5, 2)) }}; --brand-text: {{ hexdec(substr($accent, 1, 2)) }} {{ hexdec(substr($accent, 3, 2)) }} {{ hexdec(substr($accent, 5, 2)) }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title inertia>{{ $seo['title'] ?? setting('site.name', 'Kuyoto') }}</title>
    @if(!empty($seo['description']))<meta name="description" content="{{ $seo['description'] }}"><meta property="og:description" content="{{ $seo['description'] }}">@endif
    <meta property="og:title" content="{{ $seo['title'] ?? setting('site.name', 'Kuyoto') }}">
    <meta name="robots" content="{{ ($area !== 'public' || ($seo['noindex'] ?? false)) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
    @if($area === 'public')
        @if(!empty($seo['canonical']))<link rel="canonical" href="{{ $seo['canonical'] }}">@endif
        @foreach((array) setting('i18n.enabled_locales', ['en', 'hi']) as $code)<link rel="alternate" hreflang="{{ $code === 'hing' ? 'hi-Latn' : $code }}" href="{{ ($seo['canonical'] ?? url()->current()) }}{{ str_contains($seo['canonical'] ?? '', '?') ? '&' : '?' }}lang={{ $code }}">@endforeach
        <meta property="og:type" content="website"><meta property="og:site_name" content="{{ setting('site.name', 'Kuyoto') }}">
        <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}"><meta property="og:image" content="{{ $seo['og_image'] ?? '' }}"><meta name="twitter:card" content="summary_large_image">
        @foreach($seo['schemas'] ?? [] as $s)<script type="application/ld+json">{!! json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>@endforeach
        @if($v = setting('seo.google_site_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
    @endif
    <meta name="theme-color" content="#0A0A0A">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon-180.png') }}"><link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    {{-- No theme flash: resolve data-theme before first paint. --}}
    <script>(function(){var d=document.documentElement,m=null;try{m=localStorage.getItem('kuyoto-theme')}catch(e){}if(!m){var c=document.cookie.match(/(?:^|; )kuyoto_theme=(light|dark|system)/);m=c?c[1]:@json($mode)}if(m==='system')m=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';d.dataset.theme=m})();</script>
    @if($css = $themes->css($area === 'admin' ? 'panel' : 'website'))<style id="kuyoto-theme">{!! $css !!}</style>@endif
    @routes($area === 'admin' ? 'admin' : null)
    @viteReactRefresh
    @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
    @inertiaHead
    @if($area === 'public' && ($ga = setting('seo.ga4_id')))<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json($ga));</script>@endif
    @if($area === 'public'){!! setting('seo.head_scripts') !!}@endif
    @if($area !== 'admin' && ($ga = preg_replace('/[^A-Z0-9-]/', '', (string) setting('int.ga4'))))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ $ga }}');</script>
    @endif
    @if($area === 'public' && ($px = preg_replace('/\D/', '', (string) setting('int.meta_pixel'))))
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $px }}');fbq('track','PageView');</script>
    @endif
</head>
<body>
    @inertia
    @if($area === 'public'){!! setting('seo.body_scripts') !!}@endif
</body>
</html>
