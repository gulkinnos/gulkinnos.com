@extends('layouts.site')

@section('title', 'Sign in · '.config('app.name'))

@section('body')
    <main class="ui narrow text container">
        <div class="ui hidden section divider"></div>
        <a href="{{ route('home') }}">{{ config('app.name') }}</a>
        <h1 class="ui header">Sign in</h1>
        <form class="ui segment form" method="post" action="{{ route('login') }}">
            @csrf
            <div class="required field @error('email') error @enderror">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p class="ui pointing red basic label" id="email-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="required field @error('password') error @enderror">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p class="ui pointing red basic label" id="password-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="ui primary button" type="submit">Sign in</button>
        </form>
    </main>
@endsection
