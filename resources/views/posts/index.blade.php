@extends('layouts.site', ['title' => 'Posts', 'bodyClass' => 'form_page'])

@section('content')
<article class="post">
    <h1 class="article_title">Posts</h1>

    <h2>Start a best of</h2>
    @if ($starredByYear->isEmpty())
        <p>Star entries during the year with ☆ next to each one, or tick “Star it” on its form. A best-of draft starts from the starred entries.</p>
    @else
        <ul class="best_of_years">
            @foreach ($starredByYear as $year => $count)
                <li>
                    {{ $year }}: {{ $count }} starred
                    @if (in_array($year, $yearsWithPosts))
                        · has a post
                    @else
                        <form method="post" action="{{ route('posts.best-of', $year) }}">
                            @csrf
                            <button type="submit" class="small_button">Start best of {{ $year }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <h2>All posts</h2>
    <p><a href="{{ route('posts.create') }}">Write a new post</a></p>
    <ul>
        @foreach ($posts as $listed)
            <li>
                <a href="{{ route('posts.edit', $listed) }}">{{ $listed->title }}</a>
                @if ($listed->is_draft) <span class="draft_tag">Draft</span> @endif
                <span class="hint">{{ $listed->published_on->format('j M Y') }}</span>
            </li>
        @endforeach
    </ul>
</article>
@endsection
