<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicPageController extends Controller
{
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
