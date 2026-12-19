<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/assets/favicons/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/assets/favicons/site.webmanifest">
    <meta name="theme-color" content="#47e4fc">
    @vite('resources/css/fomantic.css')
    @stack('head')
</head>
<body>
    @yield('body')
</body>
</html>
