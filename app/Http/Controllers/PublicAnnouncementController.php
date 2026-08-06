<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicAnnouncementController extends Controller
{
    /**
     * Display a listing of publicly visible announcements.
     */
    public function index()
    {
        $announcements = Announcement::with('author')
            ->currentlyVisible()
            ->publicOrdered()
            ->paginate(12);

        return view('announcements.index', compact('announcements'));
    }

    /**
     * Display the specified announcement.
     */
    public function show(Announcement $announcement)
    {
        if (! $announcement->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        $announcement->load('author');

        return view('announcements.show', compact('announcement'));
    }
}
