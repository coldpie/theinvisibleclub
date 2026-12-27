@extends('layouts.site', ['title' => $post->title])

@section('content')
<article class="post">
    @if ($post->is_draft)
        <p class="flash">This is a draft. Only you can see it. <a href="{{ route('posts.edit', $post) }}">Edit</a></p>
    @elseauth
        <p class="admin_links"><a href="{{ route('posts.edit', $post) }}">Edit this post</a></p>
    @endif
    <time datetime="{{ $post->published_on->toDateString() }}" class="article_time">{{ $post->published_on->format('F j, Y') }}</time>
    <h1 class="article_title"><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h1>
    {!! \App\Support\Markup::block($post->body) !!}
</article>
@endsection
