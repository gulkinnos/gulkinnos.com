@extends('layouts.site')

@section('title', 'Administration · '.config('app.name'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('body')
    <header class="ui borderless inverted menu">
        <a class="header item" href="{{ route('admin.home') }}">{{ config('app.name') }} administration</a>
        <form class="right item" method="post" action="{{ route('logout') }}">
            @csrf
            <button class="ui mini basic inverted button" type="submit">Sign out</button>
        </form>
    </header>

    <main class="ui text container">
        <h1 class="ui header">Administration</h1>

        @if (session('status'))
            <div class="ui positive message" role="status">{{ session('status') }}</div>
        @endif
        @error('deployment')
            <div class="ui negative message" role="alert">{{ $message }}</div>
        @enderror

        @if (Route::has('resume.dashboard'))
            <section class="ui segment">
                <h2 class="ui header">Résumés</h2>
                <p>Manage published résumés, drafts and analytics.</p>
                <a class="ui primary button" href="{{ route('resume.dashboard') }}">Open résumé dashboard</a>
            </section>
        @endif

        @if (Route::has('files.index'))
            <section class="ui segment">
                <h2 class="ui header">Files</h2>
                <p>Organize uploads, share download links and unlock encrypted files.</p>
                <a class="ui primary button" href="{{ route('files.index') }}">Manage files</a>
            </section>
        @endif

        @if (config('administration.phpmyadmin_enabled'))
            <section class="ui segment">
                <h2 class="ui header">Database</h2>
                <p>Sign in with your MySQL account to browse and manage the database.</p>
                <a class="ui primary button" href="/phpmyadmin/">Open phpMyAdmin</a>
            </section>
        @endif

        @if (config('administration.deploy_enabled'))
            <section class="ui segment">
                <h2 class="ui header">Deploy updates</h2>
                <p>Deploy the latest host main commit and its locked résumé package. The application will briefly enter maintenance mode.</p>
                <div class="ui two column stackable grid">
                    <div class="column">
                        <h3 class="ui header">Current Version</h3>
                        @if ($currentVersion)
                            <p>
                                <code>{{ $currentVersion['hash'] }}</code><br>
                                <time datetime="{{ $currentVersion['timestamp'] }}">{{ $currentVersion['timestamp'] }}</time><br>
                                {{ $currentVersion['subject'] }}
                            </p>
                        @else
                            <p>Version details unavailable.</p>
                        @endif
                    </div>
                    <div class="column">
                        <h3 class="ui header">Available updates</h3>
                        @if ($availableUpdates === null)
                            <p>Update list unavailable. The production checkout or its cached main branch reference could not be read.</p>
                        @elseif (count($availableUpdates) === 0)
                            <p>No updates available.</p>
                        @else
                            <div class="ui relaxed divided list">
                                @foreach ($availableUpdates as $update)
                                    <div class="item">
                                        <div class="content">
                                            <div class="header"><code>{{ $update['hash'] }}</code></div>
                                            <div class="description">
                                                <time datetime="{{ $update['timestamp'] }}">{{ $update['timestamp'] }}</time><br>
                                                {{ $update['subject'] }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <p class="ui tiny grey text">Compared with the most recently fetched origin/main reference.</p>
                    </div>
                </div>
                <p>Deployment status <strong>{{ $deploymentStatus }}</strong></p>
                <a href="{{ route('admin.home') }}">Refresh status</a>
                @if ($deploymentStatus === 'Failed')
                    <div class="ui warning message">Review the deployment service journal over SSH before retrying.</div>
                @endif
                @if (! in_array($deploymentStatus, ['Running', 'Unavailable'], true))
                    <div class="ui divider"></div>
                    <form class="ui form" method="post" action="{{ route('admin.deploy') }}">
                        @csrf
                        <div class="required field @error('password') error @enderror">
                            <label for="password">Confirm your administrator password</label>
                            <input id="password" type="password" name="password" autocomplete="current-password" required>
                            @error('password')
                                <p class="ui pointing red basic label" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <button class="ui primary button" type="submit">Deploy updates</button>
                    </form>
                @endif
            </section>
        @endif
    </main>
@endsection
