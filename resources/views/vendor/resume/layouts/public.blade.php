<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.site-branding')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title')</title>
    @vite(array_filter([config('resume.framework_css'), config('resume.public_css'), config('resume.print_css')]))
    @stack('head')
</head>
<body>
    @yield('content')
</body>
</html>
