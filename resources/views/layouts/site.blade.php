<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} &bull; {{ config('site.name') }}</title>
    <meta name="description" content="{{ $description ?? config('site.tagline') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:site_name" content="{{ config('site.name') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/avatar.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://api.fontshare.com">
    <link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>
    <link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=supreme@400,401,500,501,700,701,800,801&display=swap">
    <link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="{{ $bodyClass ?? '' }}">
<nav id="overlord">
    <a id="lockup" href="{{ route('home') }}">
        <img src="/avatar.png" alt="" width="28" height="28">
        <span>{{ config('site.name') }}</span>
    </a>
    <div id="site_nav">
        <a class="nav_search" href="{{ route('search') }}" aria-label="Search">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
            <span>Search</span>
        </a>
        @auth
            <a class="nav_add" href="{{ route('entries.create') }}">Add</a>
            <a href="{{ route('posts.index') }}">Posts</a>
        @endauth
    </div>
</nav>

@if (session('status'))
    <p class="flash" role="status">{{ session('status') }}</p>
@endif

<section id="container">
    @yield('content')
</section>

@yield('after')

<footer id="blog_foot">
    <nav class="archive" aria-label="Archive">
        <ul>
            @foreach ($years ?? [] as $archiveYear)
                <li><a href="{{ route('years.show', $archiveYear) }}">{{ $archiveYear }}</a></li>
            @endforeach
        </ul>
        @if (! empty($posts) && count($posts))
            <ul>
                @foreach ($posts as $archivePost)
                    <li><a href="{{ route('posts.show', $archivePost) }}">{{ $archivePost->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </nav>
    <a class="foot_lockup" href="{{ route('home') }}">
        <img src="/avatar.png" alt="" width="40" height="40">
        <span>{{ config('site.name') }}</span>
    </a>
    @auth
        <form class="sign_out" method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign out</button>
        </form>
    @endauth
</footer>

@auth
    @unless (request()->routeIs('entries.*'))
        <a class="add_button" href="{{ route('entries.create') }}" aria-label="Add an entry">+</a>
    @endunless
@endauth
</body>
</html>
