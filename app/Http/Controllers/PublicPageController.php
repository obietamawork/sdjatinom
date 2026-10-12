<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicPageController extends Controller
{
    /**
     * List every published page as a grid.
     */
    public function index()
    {
        $pages = Page::published()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'excerpt']);

        return view('pages.index', compact('pages'));
    }

    /**
     * Display the specified page.
     */
    public function show(Page $page)
    {
        // Only published pages are visible to the public
        if (! $page->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        return view('pages.show', compact('page'));
    }
}
