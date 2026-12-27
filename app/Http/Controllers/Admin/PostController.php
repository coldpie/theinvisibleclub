<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DraftBestOf;
use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        $starredByYear = Entry::where('starred', true)
            ->get(['date'])
            ->countBy(fn (Entry $entry) => $entry->date->year)
            ->sortKeysDesc();

        return view('posts.index', [
            'posts' => Post::orderByDesc('published_on')->get(),
            'starredByYear' => $starredByYear,
            'yearsWithPosts' => Post::whereNotNull('year')->pluck('year')->all(),
        ]);
    }

    public function create(): View
    {
        return view('posts.form', ['post' => new Post(['published_on' => today(), 'is_draft' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = Post::create($this->validated($request));

        return redirect()->route('posts.edit', $post)->with('status', $post->is_draft ? 'Draft saved.' : 'Published.');
    }

    public function draftBestOf(int $year, DraftBestOf $draftBestOf): RedirectResponse
    {
        $post = $draftBestOf($year);

        if (! $post) {
            return back()->with('status', "Star some entries from {$year} first.");
        }

        return redirect()->route('posts.edit', $post)->with('status', $post->wasRecentlyCreated
            ? "Started from {$year}'s starred entries."
            : "{$year} already has a post, so here it is.");
    }

    public function edit(Post $post): View
    {
        return view('posts.form', ['post' => $post]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $post->update($this->validated($request, $post));

        return redirect()->route('posts.edit', $post)->with('status', $post->is_draft ? 'Draft saved.' : 'Saved and published.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('posts.index')->with('status', 'Deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Post $post = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);

        $fields = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'max:120', 'regex:/^(?!\d+$)[a-z0-9-]+$/',
                Rule::notIn(Post::RESERVED_SLUGS),
                Rule::unique('posts', 'slug')->ignore($post),
            ],
            'published_on' => ['required', 'date'],
            'year' => ['nullable', 'integer', 'between:1900,2100', Rule::unique('posts', 'year')->ignore($post)],
            'body' => ['nullable', 'string', 'max:200000'],
            'is_draft' => ['boolean'],
        ], [
            'slug.regex' => 'Use letters, numbers and dashes, and not only numbers.',
            'slug.not_in' => 'That address is used by another page.',
            'year.unique' => 'Another post already rounds up that year.',
        ]);

        return [...$fields, 'body' => (string) ($fields['body'] ?? '')];
    }
}
