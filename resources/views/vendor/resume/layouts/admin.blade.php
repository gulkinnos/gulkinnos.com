<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.site-branding')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Résumé administration</title>
    @vite(array_filter([config('resume.framework_css'), config('resume.admin_css')]))
    @stack('head')
</head>
<body>
    <div class="resume-admin">
        <a class="resume-admin-skip" href="#resume-admin-main">Skip to content</a>
        <header class="resume-admin-top">
            <div class="ui borderless inverted menu">
                <a class="header item" href="{{ route('resume.dashboard') }}">Résumé administration</a>
                @if (Route::has('logout'))
                    <form class="right item" method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="ui mini basic inverted button" type="submit">Sign out</button>
                    </form>
                @endif
            </div>
        </header>

        <div class="resume-admin-frame">
            <aside class="resume-admin-sidebar">
                @include('resume::layouts.navigation')
            </aside>
            <details class="resume-admin-mobile">
                <summary class="ui basic button"><i class="bars icon" aria-hidden="true"></i> Navigation</summary>
                @include('resume::layouts.navigation')
            </details>
            <main class="resume-admin-main" id="resume-admin-main">
                @if (session('status'))
                    <x-resume::message type="positive" :text="session('status')" />
                @endif
                @if ($errors->any())
                    <x-resume::message type="negative" text="Review the highlighted fields and try again." />
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
