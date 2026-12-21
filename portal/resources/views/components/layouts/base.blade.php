@props(['title' => null, 'description' => null, 'canonical' => null, 'noindex' => false])
@php($siteName = config('society.short_name'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · '.$siteName : config('society.name') }}</title>
    <meta name="description" content="{{ $description ?? config('society.tagline') }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @if ($noindex)<meta name="robots" content="noindex, nofollow">@endif
    <meta property="og:title" content="{{ $title ?? config('society.name') }}">
    <meta property="og:description" content="{{ $description ?? config('society.tagline') }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset(config('society.logo')) }}">
    <meta name="theme-color" content="#1c39c4">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body {{ $attributes->merge(['class' => 'min-h-full flex flex-col']) }}>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Skip to main content</a>
    {{ $slot }}
    @livewireScripts
</body>
</html>
