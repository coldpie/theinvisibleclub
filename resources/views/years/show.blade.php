@php
    use App\Support\Markup;
    $monthNames = fn (int $month) => \Illuminate\Support\Carbon::create($year, $month, 1)->format('F');
@endphp
@extends('layouts.site', [
    'title' => "Seen / read / heard {$year}",
    'description' => "Everything seen, read and heard in {$year}, month by month.",
])

@section('content')
<article class="post">
    <time datetime="{{ $stamp->toDateString() }}" class="article_time">{{ $stamp->format('F j, Y') }}</time>
    <h1 class="article_title"><a href="{{ route('years.show', $year) }}">Seen / read / heard {{ $year }}</a></h1>

    {!! Markup::block($page->intro) !!}

    @if ($bestOf && ! str_contains((string) $page->intro, '/'.$bestOf->slug))
        <p><em>Or read <a href="{{ route('posts.show', $bestOf) }}">the best things of {{ $year }}</a></em></p>
    @endif

    @if ($months->isNotEmpty())
        <p class="month_index">
            @foreach ($months->keys()->sort() as $month)
                — <a href="#{{ strtolower($monthNames($month)) }}-{{ $year }}">{{ $monthNames($month) }}</a>@unless ($loop->last)<br>@endunless
            @endforeach
        </p>
    @endif

    <p class="legend">
        — All caps, bold: <a class="legend_link" href="{{ route('search', ['type' => 'movies']) }}"><strong>MOVIE</strong></a><br>
        — All caps, bold, asterisk: <a class="legend_link" href="{{ route('search', ['type' => 'tv']) }}"><strong>SHORT*</strong> or <strong>ONLINE VIDEO*</strong> or <strong>TV*</strong></a><br>
        — All caps, Italics: <a class="legend_link" href="{{ route('search', ['type' => 'art']) }}"><em>ART / LIVE EVENT / THEATRE</em></a><br>
        — Italics, bold: <a class="legend_link" href="{{ route('search', ['type' => 'books']) }}"><strong><em>Book</em></strong> or <strong><em>Short Story</em></strong></a><br>
        — Quotation marks: <a class="legend_link" href="{{ route('search', ['type' => 'audio']) }}">“Audio”</a><br>
        — Italics: <a class="legend_link" href="{{ route('search', ['type' => 'articles']) }}"><em>Article</em></a>@if ($page->legend_link) <a href="{{ $page->legend_link }}">^^</a>@endif
    </p>

    @auth
        <p class="admin_links">
            <a href="{{ route('year-pages.edit', $year) }}">Edit the top and bottom of {{ $year }}</a>
            · <a href="{{ route('posts.index') }}">Best of and other posts</a>
        </p>
    @endauth

    @if ($onTheGo->isNotEmpty())
        <hr>
        <h1 id="on-the-go">On the go <a class="head_anchor" href="#on-the-go">#</a></h1>
        <ul>
            @foreach ($onTheGo as $goingEntry)
                @include('years._entry', ['entry' => $goingEntry])
            @endforeach
        </ul>
    @endif

    @forelse ($months as $month => $blocks)
        <hr>
        <h1 id="{{ strtolower($monthNames($month)) }}-{{ $year }}">{{ $monthNames($month) }} {{ $year }} <a class="head_anchor" href="#{{ strtolower($monthNames($month)) }}-{{ $year }}">#</a></h1>

        @foreach ($blocks as $block)
            @if (is_array($block))
                <ul>
                    @foreach ($block as $entry)
                        @include('years._entry', ['entry' => $entry])
                    @endforeach
                </ul>
            @else
                <div class="interlude" id="entry-{{ $block->id }}">
                    {!! Markup::block($block->body) !!}
                    @auth<a class="edit_link" href="{{ route('entries.edit', $block) }}">edit</a>@endauth
                </div>
            @endif
        @endforeach
    @empty
        @if ($onTheGo->isEmpty())
            <hr>
            <p>Nothing yet.</p>
        @endif
    @endforelse

    {!! Markup::block($page->outro) !!}
</article>
@endsection

@section('after')
    @if ($previousYear)
        <section id="readnext">
            <a href="{{ route('years.show', $previousYear) }}">
                <h4 class="readnext_header">Now read this</h4>
                <h3 class="readnext_title">Seen / read / heard {{ $previousYear }}</h3>
                <p class="readnext_content">Everything seen, read and heard in {{ $previousYear }}, month by month. <span class="continue_btn">Continue&nbsp;&rarr;</span></p>
            </a>
        </section>
    @endif
@endsection
