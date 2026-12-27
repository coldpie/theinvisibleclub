@php
    use App\Enums\Medium;
    $editing = $entry->exists;
    $medium = old('medium', $entry->medium?->value ?? Medium::Movie->value);
    $date = old('date', $entry->date?->format('Y-m-d'));
    $startedOn = old('started_on', $entry->started_on?->format('Y-m-d'));
    $status = old('status', $editing && $entry->date === null ? 'started' : 'finished');
    $showMore = $editing || old('status') === 'started' || $errors->hasAny(['date', 'started_on', 'author', 'note', 'emoji', 'image']);
    $mediums = collect(Medium::cases())->mapWithKeys(fn (Medium $m) => [$m->value => [
        'caps' => $m->usesCapitals(),
        'bold' => $m->isBold(),
        'italic' => $m->isItalic(),
        'asterisk' => $m->hasAsterisk(),
        'quoted' => $m->isQuoted(),
    ]]);
@endphp
@extends('layouts.site', ['title' => $editing ? 'Edit entry' : 'Add', 'bodyClass' => 'form_page'])

@section('content')
<article class="post form_page">
    <h1 class="article_title">{{ $editing ? 'Edit' : 'Seen, read, heard' }}</h1>

    <form class="stack" id="entry_form" method="post" enctype="multipart/form-data"
          action="{{ $editing ? route('entries.update', $entry) : route('entries.store') }}">
        @csrf
        @if ($editing) @method('put') @endif

        <fieldset class="medium_choices">
            <legend class="label">What was it?</legend>
            @foreach (Medium::cases() as $choice)
                <label class="chip">
                    <input type="radio" name="medium" value="{{ $choice->value }}" @checked($medium === $choice->value)>
                    <span>{{ $choice->label() }}</span>
                </label>
            @endforeach
        </fieldset>
        @error('medium')<p class="field_error">{{ $message }}</p>@enderror

        <fieldset class="medium_choices" data-for="entry">
            <legend class="visually_hidden">Finished it, or just started?</legend>
            <label class="chip">
                <input type="radio" name="status" value="finished" @checked($status === 'finished')>
                <span>Finished it</span>
            </label>
            <label class="chip">
                <input type="radio" name="status" value="started" @checked($status === 'started')>
                <span>Just started</span>
            </label>
        </fieldset>

        <div data-for="entry">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $entry->title) }}"
                   autocomplete="off" @unless ($editing) autofocus @endunless>
            @error('title')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="url"><span data-for="entry">Link</span><span data-for="interlude">Link the image to</span> <span class="hint">optional</span></label>
            <input type="url" id="url" name="url" inputmode="url" autocapitalize="none" value="{{ old('url', $entry->url) }}" placeholder="https://">
            @error('url')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div data-for="interlude">
            <label for="interlude_image">Image</label>
            <input type="file" id="interlude_image" name="image" accept="image/*">
            @error('image')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div data-for="entry">
            <label for="quote">Quote <span class="hint">optional, quotation marks are added for you</span></label>
            <textarea id="quote" name="quote" rows="3">{{ old('quote', $entry->quote) }}</textarea>
            @error('quote')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div data-for="entry">
            <label for="thought">Thought <span class="hint">optional, links as [text](https://…)</span></label>
            <textarea id="thought" name="thought" rows="3">{{ old('thought', $entry->thought) }}</textarea>
            @error('thought')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div data-for="interlude">
            <label for="body">Embed or text <span class="hint">optional: paste a YouTube or Spotify embed, or write Markdown</span></label>
            <textarea id="body" name="body" rows="4">{{ old('body', $entry->body) }}</textarea>
            @error('body')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <p class="preview" data-for="entry" aria-live="polite">
            <span class="preview_label">Preview</span>
            <span id="preview_line"></span>
        </p>

        <details class="more" @if ($showMore) open @endif>
            <summary>Date and details</summary>
            <div class="stack_inner">
                <div class="row">
                    <div data-status="finished">
                        <label for="date">Finished</label>
                        <input type="date" id="date" name="date" value="{{ $date }}" required>
                        @error('date')<p class="field_error">{{ $message }}</p>@enderror
                    </div>
                    <div data-for="entry">
                        <label for="started_on">Started</label>
                        <input type="date" id="started_on" name="started_on" value="{{ $startedOn }}">
                        @error('started_on')<p class="field_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="check" data-for="entry" data-status="finished">
                    <input type="hidden" name="date_is_approximate" value="0">
                    <input type="checkbox" name="date_is_approximate" value="1" @checked(old('date_is_approximate', $entry->date_is_approximate))>
                    Finished some time before this date
                </label>

                <div data-for="entry">
                    <label for="author">By <span class="hint">author, for books</span></label>
                    <input type="text" id="author" name="author" value="{{ old('author', $entry->author) }}" autocomplete="off">
                </div>

                <div data-for="entry">
                    <label for="note">Note after the title <span class="hint">e.g. at Tate Modern, — season 4</span></label>
                    <input type="text" id="note" name="note" value="{{ old('note', $entry->note) }}" autocomplete="off">
                    @error('note')<p class="field_error">{{ $message }}</p>@enderror
                </div>

                <div data-for="entry">
                    <label for="emoji">Emoji</label>
                    <div class="medium_choices">
                        @foreach (['' => 'None', '📽️' => '📽️ Cinema', '✈️' => '✈️ Plane'] as $value => $label)
                            <label class="chip">
                                <input type="radio" name="emoji_choice" value="{{ $value }}" @checked(old('emoji', $entry->emoji ?? '') === $value)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <input type="text" id="emoji" name="emoji" value="{{ old('emoji', $entry->emoji) }}" placeholder="or type one" style="margin-top: 8px; width: 9em;">
                </div>

                <label class="check" data-for="entry">
                    <input type="hidden" name="abandoned" value="0">
                    <input type="checkbox" name="abandoned" value="1" @checked(old('abandoned', $entry->abandoned))>
                    Gave up on it (strike it through)
                </label>

                <label class="check" data-for="entry">
                    <input type="hidden" name="starred" value="0">
                    <input type="checkbox" name="starred" value="1" @checked(old('starred', $entry->starred))>
                    Star it for the year’s best of
                </label>

                <div data-for="entry">
                    <label for="entry_image">Image under the entry <span class="hint">optional</span></label>
                    <input type="file" id="entry_image" name="image" accept="image/*">
                    @error('image')<p class="field_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </details>

        <div class="actions">
            <button type="submit" class="primary">{{ $editing ? 'Save' : 'File it' }}</button>
        </div>
    </form>

    @if (! $editing && $onTheGo->isNotEmpty())
        <hr>
        <h1 id="on-the-go">On the go</h1>
        <ul>
            @foreach ($onTheGo as $goingEntry)
                @include('years._entry', ['entry' => $goingEntry])
            @endforeach
        </ul>
    @endif

    @if ($editing)
        <form method="post" action="{{ route('entries.destroy', $entry) }}" onsubmit="return confirm('Delete this entry?')">
            @csrf
            @method('delete')
            <button type="submit" class="danger">Delete this entry</button>
        </form>
    @endif
</article>

<script>
(() => {
    const mediums = @json($mediums);
    const form = document.getElementById('entry_form');
    const field = (name) => form.elements[name];
    const preview = document.getElementById('preview_line');
    const escape = (text) => text.replace(/[&<>"]/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    const dayMonth = (value) => value ? value.split('-').reverse().slice(0, 2).join('/') : '';

    function selectedMedium() {
        return form.querySelector('input[name=medium]:checked')?.value ?? 'movie';
    }

    function sync() {
        const medium = selectedMedium();
        const style = mediums[medium];
        const isInterlude = medium === 'interlude';

        const status = isInterlude ? 'finished' : (form.querySelector('input[name=status]:checked')?.value ?? 'finished');
        const onTheGo = status === 'started';

        form.querySelectorAll('[data-for], [data-status]').forEach((element) => {
            const show = (! element.dataset.for || element.dataset.for === (isInterlude ? 'interlude' : 'entry'))
                && (! element.dataset.status || element.dataset.status === status);
            element.hidden = ! show;
            element.querySelectorAll('input, textarea').forEach((input) => input.disabled = ! show);
        });

        field('title').setAttribute('autocapitalize', style.caps ? 'characters' : 'words');

        let title = field('title').value.trim();
        if (style.caps && ! {{ $editing ? 'true' : 'false' }}) title = title.toUpperCase();
        let html = escape(title || '…');
        if (field('url').value.trim()) html = `<a href="#">${html}</a>`;
        if (style.quoted) html = `“${html}”`;
        if (style.asterisk) html += '*';
        if (style.italic) html = `<em>${html}</em>`;
        if (style.bold) html = `<strong>${html}</strong>`;
        if (form.querySelector('input[name=abandoned][type=checkbox]').checked) html = `<del>${html}</del>`;

        const date = field('date').value;
        const approximate = form.querySelector('input[name=date_is_approximate][type=checkbox]').checked;
        const trailing = [
            field('author').value.trim() ? 'by ' + escape(field('author').value.trim()) : '',
            escape(field('note').value.trim()),
            field('started_on').value && ! onTheGo ? '( &lt; ' + dayMonth(field('started_on').value) + ')' : '',
            escape(field('emoji').value.trim()),
        ].filter(Boolean).join(' ');

        const label = onTheGo
            ? 'since ' + dayMonth(field('started_on').value)
            : (approximate ? `( &lt; ${dayMonth(date)})` : dayMonth(date));
        preview.innerHTML = label + ' — ' + html + (trailing ? ' ' + trailing : '');
    }

    const today = @json(today()->format('Y-m-d'));

    form.querySelectorAll('input[name=status]').forEach((radio) => radio.addEventListener('change', () => {
        if (radio.value === 'started') {
            if (! field('started_on').value) field('started_on').value = today;
            form.querySelector('details.more').open = true;
        } else if (! field('date').value) {
            field('date').value = today;
        }
    }));

    form.querySelectorAll('input[name=emoji_choice]').forEach((radio) => radio.addEventListener('change', () => {
        field('emoji').value = radio.value;
        sync();
    }));

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
