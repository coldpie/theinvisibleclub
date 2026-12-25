@extends('layouts.site', ['title' => $post->title])

@section('content')
<article class="post">
    <time datetime="{{ $post->published_on->toDateString() }}" class="article_time">{{ $post->published_on->format('F j, Y') }}</time>
    <h1 class="article_title"><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h1>
    {!! \App\Support\Markup::block($post->body) !!}
</article>
@endsection
