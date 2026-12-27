<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\YearPage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.site', function (\Illuminate\View\View $view) {
            $data = $view->getData();

            $view->with([
                'years' => $data['years'] ?? YearPage::orderByDesc('year')->pluck('year'),
                'posts' => $data['posts'] ?? Post::published()->orderByDesc('published_on')->get(),
            ]);
        });
    }
}
