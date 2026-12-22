@props(['title' => null, 'description' => null, 'canonical' => null, 'noindex' => false, 'image' => null, 'ogType' => 'website', 'analytics' => false])
@php($siteName = config('society.short_name'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? $title.' · '.$siteName : config('society.name') }}</title>
    <meta name="description" content="{{ $description ?? config('society.tagline') }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @if ($noindex)<meta name="robots" content="noindex, nofollow">@endif
    <meta property="og:site_name" content="{{ config('society.name') }}">
    <meta property="og:title" content="{{ $title ?? config('society.name') }}">
    <meta property="og:description" content="{{ $description ?? config('society.tagline') }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    <meta property="og:image" content="{{ $image ?? asset(config('society.logo')) }}">
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    @if ($analytics && ! $noindex && preg_match('/^G-[A-Z0-9]{4,20}$/', (string) \App\Models\Setting::get('analytics.ga4_id')))
        @php($ga = \App\Models\Setting::get('analytics.ga4_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $ga }}',{anonymize_ip:true});</script>
    @endif
    <meta name="theme-color" content="{{ \App\Support\Appearance::themeColor() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('society.short_name') }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! \App\Support\Appearance::css() !!}</style>
    @livewireStyles
</head>
<body {{ $attributes->merge(['class' => 'min-h-full flex flex-col']) }}>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Skip to main content</a>
    {{ $slot }}
    @livewireScripts
</body>
</html>
