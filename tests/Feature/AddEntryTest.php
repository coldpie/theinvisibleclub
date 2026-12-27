<?php

namespace Tests\Feature;

use App\Enums\Medium;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AddEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.email' => 'me@example.com', 'admin.password' => 'secret-words']);
        Carbon::setTestNow('2026-12-25 23:30:00');
    }

    public function test_visitors_can_read_but_not_add(): void
    {
        Entry::factory()->create(['date' => '2024-03-01', 'title' => 'DUNE']);

        $this->get('/2024')->assertOk()->assertSee('DUNE')->assertDontSee('edit</a>', false);
        $this->get('/add')->assertRedirect('/login');
        $this->post('/entries', ['medium' => 'movie', 'title' => 'X', 'date' => '2024-03-02'])->assertRedirect('/login');
        $this->assertSame(1, Entry::count());
    }

    public function test_only_the_configured_account_can_sign_in(): void
    {
        $this->post('/login', ['email' => 'me@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'Me@Example.com', 'password' => 'secret-words'])->assertRedirect('/add');
        $this->assertAuthenticated();
    }

    public function test_an_entry_files_under_today_in_house_style(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/add')->assertOk()->assertSee('value="2026-12-25"', false);

        $this->post('/entries', [
            'medium' => 'tv',
            'title' => 'The bear',
            'url' => 'https://example.com/bear',
            'quote' => 'Every second counts',
            'date' => '2026-12-25',
            'started_on' => '2026-12-20',
        ])->assertRedirect();

        $entry = Entry::sole();
        $this->assertSame('THE BEAR', $entry->title);
        $this->assertSame('“Every second counts”', $entry->quote);

        $this->get('/2026')
            ->assertSee('25/12 — <strong><a href="https://example.com/bear">THE BEAR</a>*</strong> ( &lt; 20/12)', false)
            ->assertSee('<p>“Every second counts”</p>', false);
    }

    public function test_books_keep_their_case_and_editing_can_backdate(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/entries', ['medium' => 'book', 'title' => 'Orbital', 'author' => 'Samantha Harvey', 'date' => '2026-12-25']);
        $entry = Entry::sole();
        $this->assertSame('Orbital', $entry->title);

        $this->put("/entries/{$entry->id}", [
            'medium' => 'book',
            'title' => 'Orbital',
            'author' => 'Samantha Harvey',
            'date' => '2025-03-01',
            'date_is_approximate' => '1',
            'abandoned' => '1',
        ])->assertRedirect();

        $this->get('/2025')->assertSee('( &lt; 01/03) — <del><strong><em>Orbital</em></strong></del> by Samantha Harvey', false);
        $this->get('/2026')->assertDontSee('Orbital');
    }

    public function test_newest_entry_of_a_day_comes_first(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['FIRST', 'SECOND'] as $title) {
            $this->post('/entries', ['medium' => Medium::Movie->value, 'title' => $title, 'date' => '2026-12-25']);
        }

        $this->post('/entries', ['medium' => Medium::Movie->value, 'title' => 'EARLIER', 'date' => '2026-12-01']);

        $this->get('/2026')->assertSeeInOrder(['SECOND', 'FIRST', 'EARLIER']);
    }

    public function test_a_series_can_be_started_now_and_finished_later(): void
    {
        $this->actingAs(User::factory()->create());
        Entry::factory()->create(['date' => '2026-12-25', 'title' => 'EARLIER TODAY']);

        $this->post('/entries', ['medium' => 'tv', 'title' => 'Slow horses', 'status' => 'started', 'started_on' => '2026-12-20', 'date' => ''])
            ->assertSessionHasNoErrors();

        $series = Entry::where('title', 'SLOW HORSES')->sole();
        $this->assertNull($series->date);

        auth()->logout();
        $this->get('/')
            ->assertSee('since 20/12 — <strong>SLOW HORSES*</strong>', false)
            ->assertSeeInOrder(['On the go', 'SLOW HORSES', 'December 2026', 'EARLIER TODAY']);
        $this->get('/search?type=tv')->assertDontSee('SLOW HORSES');

        $this->actingAs(User::factory()->create());
        Carbon::setTestNow('2026-12-27 09:00:00');
        $this->post("/entries/{$series->id}/finish")->assertRedirect();

        $this->assertSame('2026-12-27', $series->fresh()->date->toDateString());
        $this->get('/2026')
            ->assertDontSee('On the go')
            ->assertSee('27/12 — <strong>SLOW HORSES*</strong> ( &lt; 20/12)', false);
    }

    public function test_a_started_entry_needs_a_start_date_and_a_finished_one_a_finish_date(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/entries', ['medium' => 'book', 'title' => 'Orbital', 'status' => 'started'])->assertSessionHasErrors('started_on');
        $this->post('/entries', ['medium' => 'book', 'title' => 'Orbital', 'status' => 'finished'])->assertSessionHasErrors('date');
        $this->assertSame(0, Entry::count());
    }
}
