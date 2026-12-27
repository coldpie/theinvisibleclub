<?php

namespace Tests\Feature;

use App\Enums\Medium;
use App\Models\Entry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Entry::factory()->create(['date' => '2023-03-01', 'medium' => Medium::Movie, 'title' => 'THE BEAR HUG']);
        Entry::factory()->create(['date' => '2023-04-01', 'medium' => Medium::Tv, 'title' => 'THE BEAR']);
        Entry::factory()->create(['date' => '2021-05-01', 'medium' => Medium::Short, 'title' => 'GRIZZLY', 'note' => 'about a bear']);
        Entry::factory()->create(['date' => '2022-06-01', 'medium' => Medium::Book, 'title' => 'Orbital', 'author' => 'Samantha Harvey']);
        Entry::factory()->create(['date' => '2022-07-01', 'medium' => Medium::Article, 'title' => 'Forests', 'quote' => '“A Bear walked in”']);
        Entry::factory()->create(['date' => '2022-08-01', 'medium' => Medium::Interlude, 'title' => null, 'body' => 'bear photo']);
    }

    public function test_words_match_any_part_of_an_entry_across_years_newest_first(): void
    {
        $this->get('/search?q=bear')
            ->assertOk()
            ->assertSee('4 entries')
            ->assertSeeInOrder(['April 2023', 'THE BEAR', 'March 2023', 'THE BEAR HUG', 'July 2022', 'Forests', 'May 2021', 'GRIZZLY'])
            ->assertDontSee('Orbital')
            ->assertDontSee('bear photo');

        $this->get('/search?q=harvey')->assertSee('Orbital')->assertSee('1 entry');
    }

    public function test_a_type_covers_every_medium_on_its_legend_line(): void
    {
        $this->get('/search?q=bear&type=tv')
            ->assertSee('THE BEAR')
            ->assertSee('GRIZZLY')
            ->assertDontSee('THE BEAR HUG')
            ->assertDontSee('Forests');

        $this->get('/search?type=books')->assertSee('Orbital')->assertDontSee('THE BEAR');
    }

    public function test_year_legend_links_to_its_filter(): void
    {
        $this->get('/2023')->assertSee('href="'.route('search', ['type' => 'movies']).'"', false);
    }
}
