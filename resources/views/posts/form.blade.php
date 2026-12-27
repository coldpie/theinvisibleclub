@php $editing = $post->exists; @endphp
@extends('layouts.site', ['title' => $editing ? "Edit {$post->title}" : 'New post', 'bodyClass' => 'form_page'])

@section('content')
<article class="post">
    <h1 class="article_title">{{ $editing ? 'Edit post' : 'New post' }}</h1>

    @if ($editing)
        <p class="admin_links">
            <a href="{{ route('posts.show', $post) }}">{{ $post->is_draft ? 'Preview the draft' : 'View the post' }}</a>
            · <a href="{{ route('posts.index') }}">All posts</a>
        </p>
    @endif

    <form class="stack" id="post_form" method="post" action="{{ $editing ? route('posts.update', $post) : route('posts.store') }}">
        @csrf
        @if ($editing) @method('put') @endif

        <div>
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $post->title) }}" required>
            @error('title')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div class="row">
            <div>
                <label for="published_on">Date</label>
                <input type="date" id="published_on" name="published_on" value="{{ old('published_on', $post->published_on?->format('Y-m-d')) }}" required>
                @error('published_on')<p class="field_error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="year">Best of year <span class="hint">optional</span></label>
                <input type="text" inputmode="numeric" id="year" name="year" value="{{ old('year', $post->year) }}" placeholder="e.g. {{ today()->year }}">
                @error('year')<p class="field_error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="slug">Address <span class="hint">theinvisible.club/… (from the title if left empty)</span></label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" autocapitalize="none" autocomplete="off">
            @error('slug')<p class="field_error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="body">Post <span class="hint">Markdown: *italic*, **bold**, [link](https://…), &gt; quote</span></label>
            <textarea id="body" name="body" rows="22" class="post_body">{{ old('body', $post->body) }}</textarea>
            @error('body')<p class="field_error">{{ $message }}</p>@enderror
            <label class="small_button image_button">
                Insert image
                <input type="file" id="image_picker" accept="image/*" hidden>
            </label>
            <span class="hint" id="image_status" role="status"></span>
        </div>

        <label class="check">
            <input type="hidden" name="is_draft" value="1">
            <input type="checkbox" name="is_draft" value="0" @checked(! old('is_draft', $post->is_draft))>
            Published, so anyone can read it
        </label>

        <div class="actions">
            <button type="submit" class="primary">Save</button>
        </div>
    </form>

    @if ($editing)
        <form method="post" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">
            @csrf
            @method('delete')
            <button type="submit" class="danger">Delete this post</button>
        </form>
    @endif
</article>

<script>
(() => {
    const picker = document.getElementById('image_picker');
    const body = document.getElementById('body');
    const status = document.getElementById('image_status');

    picker.addEventListener('change', async () => {
        const file = picker.files[0];
        if (! file) return;

        const start = body.selectionStart;
        const data = new FormData();
        data.append('image', file);
        status.textContent = 'Uploading…';

        const response = await fetch(@json(route('images.store')), {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json'},
            body: data,
        });
        picker.value = '';

        if (! response.ok) {
            status.textContent = 'That image could not be uploaded.';
            return;
        }

        const {markdown} = await response.json();
        const insert = `\n\n${markdown}\n\n`;
        body.value = body.value.slice(0, start) + insert + body.value.slice(start);
        body.selectionStart = body.selectionEnd = start + insert.length;
        body.focus();
        status.textContent = 'Image added. Save to keep it.';
    });
})();
</script>
@endsection
