<?php

namespace Tests\Feature;

use App\Enums\Medium;
use App\Models\Entry;
use App\Models\Post;
use App\Models\YearPage;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SvbtleImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('svbtle:import', ['--skip-images' => true])->assertSuccessful();
    }

    public function test_every_line_of_the_2023_page_becomes_an_entry(): void
    {
        $page = HTMLDocument::createFromString(
            file_get_contents(base_path('database/import/svbtle/seen-read-heard-2023.html')),
            LIBXML_NOERROR,
        );

        $this->assertSame(
            $page->querySelectorAll('article ul > li')->length,
            Entry::inYear(2023)->where('medium', '!=', Medium::Interlude)->count(),
        );
        $this->assertSame([2019, 2020, 2021, 2022, 2023], YearPage::orderBy('year')->pluck('year')->all());
        $this->assertSame(['best-things-2019', 'best-things-2020'], Post::orderBy('slug')->pluck('slug')->all());
    }

    public function test_typography_is_read_back_into_mediums_and_details(): void
    {
        $time = Entry::inYear(2023)->where('title', 'TIME')->sole();
        $this->assertSame(Medium::Tv, $time->medium);
        $this->assertSame('2023-11-08', $time->date->toDateString());
        $this->assertSame('2023-11-06', $time->started_on->toDateString());
        $this->assertStringContainsString('theguardian.com', $time->url);

        $book = Entry::inYear(2023)->where('title', 'Small Things Like These')->sole();
        $this->assertSame(Medium::Book, $book->medium);
        $this->assertSame('Claire Keegan', $book->author);
        $this->assertSame('2022-10-19', $book->started_on->toDateString(), 'Started the year before it was finished');

        $rig = Entry::inYear(2023)->where('title', 'THE RIG')->sole();
        $this->assertTrue($rig->abandoned);
        $this->assertTrue($rig->date_is_approximate);
        $this->assertSame('2023-01-06', $rig->date->toDateString());

        $podcast = Entry::where('title', 'Erotic 80’s — You Must Remember This')->sole();
        $this->assertSame(Medium::Audio, $podcast->medium);

        $this->assertSame('✈️', Entry::where('title', 'JOYRIDE')->value('emoji'));
        $this->assertSame('( < 11/22)', Entry::where('title', 'SLOW HORSES')->value('note'));
        $this->assertSame(Medium::Art, Entry::where('title', 'SYLVIA')->value('medium'));
        $this->assertSame(Medium::Article, Entry::where('title', 'AI Is a Lot of Work')->value('medium'));
    }

    public function test_images_and_links_point_at_this_site(): void
    {
        $text = Entry::pluck('body')->merge(Entry::pluck('quote'))->merge(Post::pluck('body'))
            ->merge(YearPage::pluck('intro'))->merge(YearPage::pluck('outro'))->implode("\n");

        $this->assertStringNotContainsString('svbtleusercontent.com', $text);
        $this->assertStringNotContainsString('invisiblebookclub.svbtle.com', $text);
        $this->assertStringContainsString('/media/svbtle/5oTotdB2RyCH8KxwfFBHVm0xspap_small.png', YearPage::find(2023)->intro);
    }

    public function test_year_page_renders_lines_as_svbtle_did(): void
    {
        $this->get('/2023')
            ->assertOk()
            ->assertSee('<strong><a href="https://www.theguardian.com/tv-and-radio/2023/oct/29/time-series-two-review-bbc-jodie-whittaker-shines-a-light-on-the-idiocy-behind-our-legal-system">TIME</a>*</strong> ( &lt; 06/11)', false)
            ->assertSee('02/02 — <strong><em>Nightcrawling</em></strong> by Leila Mottley ( &lt; 22/01)', false)
            ->assertSee('( &lt; 06/01) — <del><strong>THE RIG*</strong></del>', false)
            ->assertSee('<iframe style="border-radius:12px;" src="https://open.spotify.com/embed/playlist/', false)
            ->assertSeeInOrder(['December 2023', 'SALTBURN', 'ANATOMY OF A FALL', 'November 2023', 'January 2023', 'GLASS ONION']);
    }

    public function test_importing_twice_needs_fresh(): void
    {
        $count = Entry::count();

        $this->artisan('svbtle:import', ['--skip-images' => true])->assertFailed();
        $this->artisan('svbtle:import', ['--skip-images' => true, '--fresh' => true])->assertSuccessful();

        $this->assertSame($count, Entry::count());
    }
}
