@php use App\Support\Markup; @endphp
<li id="entry-{{ $entry->id }}">
    <p>@if (! empty($linkDate))<a class="date_link" href="{{ route('years.show', $entry->date->year) }}#entry-{{ $entry->id }}">{{ $entry->dateLabel() }}</a>@else{{ $entry->dateLabel() }}@endif — {{ $entry->titleHtml() }}{{ $entry->trailingHtml() }}@auth <button type="submit" form="star-{{ $entry->id }}" class="star_button" aria-pressed="{{ $entry->starred ? 'true' : 'false' }}" title="{{ $entry->starred ? 'Starred for the best of '.$entry->date->year : 'Star for the best of '.$entry->date->year }}">{{ $entry->starred ? '★' : '☆' }}</button><a class="edit_link" href="{{ route('entries.edit', $entry) }}">edit</a>@endauth</p>
    @auth
        <form id="star-{{ $entry->id }}" method="post" action="{{ route('entries.star', $entry) }}" hidden>@csrf</form>
    @endauth
    @if (filled($entry->quote) || filled($entry->thought))
        <blockquote>
            {!! Markup::block($entry->quote) !!}
            {!! Markup::block($entry->thought) !!}
        </blockquote>
    @endif
</li>
