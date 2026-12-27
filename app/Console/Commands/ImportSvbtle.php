<?php

namespace App\Console\Commands;

use App\Enums\Medium;
use App\Import\SvbtleParser;
use App\Models\Entry;
use App\Models\Post;
use App\Models\YearPage;
use App\Support\ImageStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('svbtle:import {--fresh : Replace entries imported before} {--skip-images : Do not copy images}')]
#[Description('Import the Seen / read / heard pages and best-things posts saved from invisiblebookclub.svbtle.com')]
class ImportSvbtle extends Command
{
    private const SOURCE = 'svbtle';

    private const DIRECTORY = 'database/import/svbtle';

    public function handle(SvbtleParser $parser): int
    {
        if (Entry::where('source', self::SOURCE)->exists() && ! $this->option('fresh')) {
            $this->error('Svbtle entries are already imported. Run with --fresh to replace them.');

            return self::FAILURE;
        }

        $years = [];

        foreach (glob(base_path(self::DIRECTORY.'/seen-read-heard-*.html')) as $file) {
            $years[] = $parser->parseYear(file_get_contents($file));
        }

        usort($years, fn (array $a, array $b) => $b['year'] <=> $a['year']);
        $posts = array_map(
            fn (string $file) => $parser->parsePost(file_get_contents($file)),
            glob(base_path(self::DIRECTORY.'/best-things-*.html')),
        );

        DB::transaction(function () use ($years, $posts) {
            Entry::where('source', self::SOURCE)->delete();
            Post::where('source', self::SOURCE)->delete();

            $items = array_merge(...array_column($years, 'items'));
            $position = count($items);

            foreach ($years as $year) {
                YearPage::updateOrCreate(['year' => $year['year']], [
                    'intro' => $year['intro'] ?: null,
                    'outro' => $year['outro'] ?: null,
                    'legend_link' => $year['legend_link'],
                ]);
            }

            foreach ($items as $item) {
                $attributes = ['date' => $item['date'], 'position' => $position--, 'source' => self::SOURCE];

                Entry::create($item['kind'] === 'interlude'
                    ? [...$attributes, 'medium' => Medium::Interlude, 'body' => $item['body']]
                    : [...$attributes, ...collect($item)->only([
                        'date_is_approximate', 'medium', 'title', 'url', 'abandoned',
                        'author', 'note', 'started_on', 'emoji', 'quote',
                    ])->all()]);
            }

            foreach ($posts as $post) {
                Post::create([...$post, 'year' => (int) substr($post['slug'], -4), 'source' => self::SOURCE]);
            }
        });

        $this->info(sprintf(
            'Imported %d entries, %d interludes, %d years and %d posts.',
            Entry::where('source', self::SOURCE)->where('medium', '!=', Medium::Interlude)->count(),
            Entry::where('source', self::SOURCE)->where('medium', Medium::Interlude)->count(),
            count($years),
            count($posts),
        ));

        foreach ($parser->warnings as $warning) {
            $this->line("  {$warning}", verbosity: 'v');
        }

        if (! $this->option('skip-images')) {
            $this->copyImages($parser->images);
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $images
     */
    private function copyImages(array $images): void
    {
        $failed = [];

        $this->withProgressBar($images, function (string $image) use (&$failed) {
            if (! ImageStore::copyFrom("https://svbtleusercontent.com/{$image}", "svbtle/{$image}")) {
                $failed[] = $image;
            }
        });

        $this->newLine();
        $this->info(sprintf('Copied %d of %d images.', count($images) - count($failed), count($images)));

        foreach ($failed as $image) {
            $this->warn("  Could not copy {$image}");
        }
    }
}
