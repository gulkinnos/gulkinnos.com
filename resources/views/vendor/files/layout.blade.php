<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.site-branding')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @if (config('files.framework_css'))
        @vite(config('files.framework_css'))
    @endif
    @stack('head')
</head>
<body>
    <header class="ui inverted borderless menu">
        <a class="header item" href="{{ route('files.index') }}"><i class="folder open outline icon" aria-hidden="true"></i>Files</a>
        @if (Route::has('admin.home') && Gate::allows('manage-site'))
            <a class="item" href="{{ route('admin.home') }}">Administration</a>
        @endif
        @if (Route::has('logout'))
            <form class="right item" method="post" action="{{ route('logout') }}">
                @csrf
                <button class="ui mini basic inverted button" type="submit">Sign out</button>
            </form>
        @endif
    </header>
    @yield('body')
</body>
</html>
