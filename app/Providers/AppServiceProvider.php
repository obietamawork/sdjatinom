<?php

namespace App\Providers;

use App\Models\Page;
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
        // Share navigation pages with the public navbar component
        View::composer('components.public.navbar', function ($view) {
            $publishedPages = Page::published()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(['id', 'title', 'slug', 'excerpt', 'sort_order', 'show_in_navigation']);

            $view->with('publishedPages', $publishedPages);
            $view->with('navigationPages', $publishedPages->where('show_in_navigation', true)->values());
        });
    }
}
