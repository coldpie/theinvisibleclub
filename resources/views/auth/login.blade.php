@extends('layouts.site', ['title' => 'Sign in', 'bodyClass' => 'form_page'])

@section('content')
<article class="post form_page">
    <h1 class="article_title">Sign in</h1>

    <form class="stack" method="post" action="{{ route('login') }}">
        @csrf
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" autocapitalize="none" required autofocus>
            @error('email')<p class="field_error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="actions">
            <button type="submit" class="primary">Sign in</button>
        </div>
    </form>
</article>
@endsection
