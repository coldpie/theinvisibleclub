@extends('layouts.site', ['title' => "Edit {$page->year}", 'bodyClass' => 'form_page'])

@section('content')
<article class="post form_page">
    <h1 class="article_title">{{ $page->year }}: top and bottom</h1>

    <form class="stack" method="post" action="{{ route('year-pages.update', $page->year) }}">
        @csrf
        @method('put')
        <div>
            <label for="intro">Above the month list <span class="hint">Markdown or HTML, such as a header image</span></label>
            <textarea id="intro" name="intro" rows="6">{{ old('intro', $page->intro) }}</textarea>
            @error('intro')<p class="field_error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="legend_link">Link for the “^^” after the legend <span class="hint">optional</span></label>
            <input type="url" id="legend_link" name="legend_link" inputmode="url" value="{{ old('legend_link', $page->legend_link) }}">
            @error('legend_link')<p class="field_error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="outro">After the last month <span class="hint">Markdown or HTML</span></label>
            <textarea id="outro" name="outro" rows="6">{{ old('outro', $page->outro) }}</textarea>
            @error('outro')<p class="field_error">{{ $message }}</p>@enderror
        </div>
        <div class="actions">
            <button type="submit" class="primary">Save</button>
        </div>
    </form>
</article>
@endsection
