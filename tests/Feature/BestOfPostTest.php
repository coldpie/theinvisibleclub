<?php

namespace Tests\Feature;

use App\Enums\Medium;
use App\Models\Entry;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BestOfPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_cannot_star_or_write_posts(): void
    {
        $entry = Entry::factory()->create();

        $this->post("/entries/{$entry->id}/star")->assertRedirect('/login');
        $this->get('/posts')->assertRedirect('/login');
        $this->post('/posts/best-of/2024')->assertRedirect('/login');
        $this->assertFalse($entry->fresh()->starred);
        $this->assertSame(0, Post::count());
    }

    public function test_a_draft_starts_from_the_years_starred_entries_by_kind_in_viewing_order(): void
    {
        $this->actingAs(User::factory()->create());

        $late = Entry::factory()->create(['date' => '2024-11-02', 'title' => 'LATE FILM', 'starred' => true]);
        Entry::factory()->create(['date' => '2024-02-01', 'title' => 'EARLY FILM', 'starred' => true]);
        Entry::factory()->create(['date' => '2024-03-01', 'title' => 'FORGETTABLE FILM']);
        Entry::factory()->create(['date' => '2024-04-01', 'medium' => Medium::Book, 'title' => 'Orbital', 'author' => 'Samantha Harvey', 'starred' => true, 'quote' => '“The earth is a spaceship”']);
        Entry::factory()->create(['date' => '2023-05-01', 'title' => 'LAST YEAR', 'starred' => true]);

        $this->post("/entries/{$late->id}/star");
        $this->assertFalse($late->fresh()->starred, 'Starring a starred entry takes the star away');
        $this->post("/entries/{$late->id}/star");

        $this->post('/posts/best-of/2024')->assertRedirect();

        $post = Post::where('year', 2024)->sole();
        $this->assertTrue($post->is_draft);
        $this->assertSame('best-things-2024', $post->slug);
        $this->assertStringNotContainsString('FORGETTABLE', $post->body);
        $this->assertStringNotContainsString('LAST YEAR', $post->body);

        auth()->logout();
        $this->get('/best-things-2024')->assertNotFound();
        $this->get('/2024')->assertDontSee('best things of 2024');

        $this->actingAs(User::factory()->create());
        $this->get('/best-things-2024')
            ->assertOk()
            ->assertSee('This is a draft')
            ->assertSeeInOrder(['Films', 'EARLY FILM', 'LATE FILM', 'Books', 'Orbital', 'by Samantha Harvey', '“The earth is a spaceship”']);

        $this->post('/posts/best-of/2024');
        $this->assertSame(1, Post::count(), 'Starting the same year again opens the existing post');
    }

    public function test_publishing_shows_the_post_and_links_it_from_its_year(): void
    {
        $this->actingAs(User::factory()->create());
        Entry::factory()->create(['date' => '2024-02-01', 'title' => 'DUNE']);

        $this->post('/posts', ['title' => 'You can’t win them all — 2024', 'published_on' => '2025-01-02', 'year' => 2024, 'body' => '**Hello**', 'is_draft' => '0'])
            ->assertRedirect();

        $post = Post::sole();
        $this->assertSame('you-cant-win-them-all-2024', $post->slug);

        auth()->logout();
        $this->get("/{$post->slug}")->assertOk()->assertSee('<strong>Hello</strong>', false);
        $this->get('/2024')->assertSee('href="'.route('posts.show', $post).'"', false);
    }

    public function test_a_slug_cannot_take_an_address_the_site_uses(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['search', '2024'] as $slug) {
            $this->post('/posts', ['title' => 'X', 'slug' => $slug, 'published_on' => '2025-01-02'])->assertSessionHasErrors('slug');
        }

        $this->assertSame(0, Post::count());
    }
}
