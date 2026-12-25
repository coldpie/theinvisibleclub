@php use App\Support\Markup; @endphp
<li id="entry-{{ $entry->id }}">
    <p>{{ $entry->dateLabel() }} — {{ $entry->titleHtml() }}{{ $entry->trailingHtml() }}@auth <a class="edit_link" href="{{ route('entries.edit', $entry) }}">edit</a>@endauth</p>
    @if (filled($entry->quote) || filled($entry->thought))
        <blockquote>
            {!! Markup::block($entry->quote) !!}
            {!! Markup::block($entry->thought) !!}
        </blockquote>
    @endif
</li>
