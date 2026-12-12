<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel — Nusantara Brew')</title>

    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}">
    @yield('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/polish.css') }}">
    @include('partials.head-brand')
</head>
<body>
<div class="dashboard-layout">
    @include('partials.dashboard-sidebar')

    <div class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button type="button" class="topbar-toggle" id="sidebar-toggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="dash-sidebar">&#9776;</button>
                <div>
                    <strong class="text-sm">@yield('topbar_title', 'Panel')</strong>
                    @hasSection('topbar_context')
                        <span class="text-xs text-muted">&middot; @yield('topbar_context')</span>
                    @endif
                </div>
            </div>
            <div class="topbar-right">
                <a href="{{ url('/') }}" class="text-sm">Lihat situs</a>
            </div>
        </header>

        <main class="dash-content" id="main-content">
            @if(session('success'))
                <div class="alert alert-success" role="status" style="margin-bottom:var(--space-4);">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning" role="status" style="margin-bottom:var(--space-4);">
                    {{ session('warning') }}
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert" style="margin-bottom:var(--space-4);">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>

<script src="{{ asset('assets/js/dashboard.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
@yield('scripts')
</body>
</html>
