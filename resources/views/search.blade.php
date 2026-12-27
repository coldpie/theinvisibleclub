@extends('layouts.site', ['title' => $words !== '' ? "Search: {$words}" : 'Search'])

@section('content')
<article class="post">
    <h1 class="article_title"><a href="{{ route('search') }}">Search</a></h1>

    <form class="stack search_form" method="get" action="{{ route('search') }}" role="search">
        <div class="search_row">
            <label for="q" class="visually_hidden">Search titles, authors, notes and quotes</label>
            <input type="search" id="q" name="q" value="{{ $words }}" placeholder="Titles, authors, quotes…" autocomplete="off" enterkeyhint="search">
            <button type="submit" class="primary">Search</button>
        </div>

        <fieldset class="medium_choices">
            <legend class="visually_hidden">Kind of thing</legend>
            <label class="chip">
                <input type="radio" name="type" value="" @checked($type === null) onchange="this.form.submit()">
                <span>Everything</span>
            </label>
            @foreach ($filters as $key => $filter)
                <label class="chip">
                    <input type="radio" name="type" value="{{ $key }}" @checked($type === $key) onchange="this.form.submit()">
                    <span>{{ $filter['label'] }}</span>
                </label>
            @endforeach
        </fieldset>
    </form>

    @if ($words === '' && $type === null)
        <p class="search_summary">Search every year, or pick a kind of thing to list all of them.</p>
    @else
        <p class="search_summary">{{ implode(' ', array_filter([
            $entries->count().' '.Str::plural('entry', $entries->count()),
            $type ? 'in '.strtolower($filters[$type]['label']) : null,
            $words !== '' ? "matching “{$words}”" : null,
        ])) }}.</p>

        @foreach ($months as $month => $monthEntries)
            @php $first = $monthEntries->first()->date; @endphp
            <hr>
            <h1>{{ $first->format('F Y') }}</h1>
            <ul>
                @foreach ($monthEntries as $entry)
                    @include('years._entry', ['entry' => $entry, 'linkDate' => true])
                @endforeach
            </ul>
        @endforeach
    @endif
</article>
@endsection
