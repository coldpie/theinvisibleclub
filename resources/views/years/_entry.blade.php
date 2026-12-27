@php use App\Support\Markup; @endphp
<li id="entry-{{ $entry->id }}">
    <p>@if (! empty($linkDate))<a class="date_link" href="{{ route('years.show', $entry->date->year) }}#entry-{{ $entry->id }}">{{ $entry->dateLabel() }}</a>@else{{ $entry->dateLabel() }}@endif — {{ $entry->titleHtml() }}{{ $entry->trailingHtml() }}@auth <a class="edit_link" href="{{ route('entries.edit', $entry) }}">edit</a>@endauth</p>
    @if (filled($entry->quote) || filled($entry->thought))
        <blockquote>
            {!! Markup::block($entry->quote) !!}
            {!! Markup::block($entry->thought) !!}
        </blockquote>
    @endif
</li>
