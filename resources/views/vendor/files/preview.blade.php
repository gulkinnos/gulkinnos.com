<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.site-branding')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $file->filename }}</title>
    @vite(array_filter([config('files.css'), config('files.js')]))
</head>
<body class="file-preview">
    <header>
        <h1>{{ $file->filename }}</h1>
        @if ($downloadUrl)
            <a href="{{ $downloadUrl }}" download>Download</a>
        @endif
    </header>
    <main>
        @if ($type === 'model/stl' || $type === 'model/step')
            <div data-model="{{ $type }}" data-src="{{ $contentUrl }}">
                <p role="status">Loading model…</p>
                <div class="model-controls" hidden>
                    <span>Drag to rotate · Scroll or pinch to zoom</span>
                    <button type="button">Reset view</button>
                </div>
                <noscript>Enable JavaScript to view this model.</noscript>
            </div>
        @elseif ($type === 'text/markdown')
            <article class="file-markdown" data-markdown="{{ $contentUrl }}">Loading Markdown…</article>
        @elseif ($type === 'application/pdf')
            <object type="application/pdf" aria-label="{{ $file->filename }}" data="{{ $contentUrl }}{{ $downloadUrl ? '' : '#toolbar=0' }}">
                <p>This browser cannot display PDFs.</p>
            </object>
        @elseif ($type === 'text/plain' || $type === 'text/html')
            <iframe title="{{ $file->filename }}" sandbox src="{{ $contentUrl }}"></iframe>
        @elseif (str_starts_with($type ?? '', 'image/'))
            <img src="{{ $contentUrl }}" alt="{{ $file->filename }}">
        @elseif (str_starts_with($type ?? '', 'audio/'))
            <audio src="{{ $contentUrl }}" controls @if (!$downloadUrl) controlslist="nodownload" @endif></audio>
        @elseif (str_starts_with($type ?? '', 'video/'))
            <video src="{{ $contentUrl }}" controls playsinline @if (!$downloadUrl) controlslist="nodownload" @endif></video>
        @else
            <p role="status">No browser preview is available for this file type.</p>
        @endif
    </main>
</body>
</html>
