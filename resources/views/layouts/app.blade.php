<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $brand['name'] }}</title>
    @include('partials.fonts')
    @include('partials.favicon')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('head')
    @if($brandCss = app(\App\Support\Branding::class)->css($brand['color']))<style>{!! $brandCss !!}</style>@endif
</head>
<body>
<div class="z-preloader" aria-hidden="true"><span></span></div>
<div class="z-app">
    @include('partials.sidebar')

    <div class="z-main">
        @include('partials.topbar')

        <main class="z-content">
            @include('partials.flash')
            @include('partials.subscription-notice')
            @yield('content')
        </main>

        <footer class="z-footer">
            <span>&copy; {{ date('Y') }} {{ $brand['name'] }}.@unless($brand['hide_powered_by']) One platform, every profession.@endunless</span>
            <span>{{ $workspace?->name }}</span>
        </footer>
    </div>
</div>
<div class="z-backdrop" onclick="zonseo.closeSidebar()"></div>

@include('partials.new-workspace-modal')
@stack('modals')
@stack('scripts')
</body>
</html>
