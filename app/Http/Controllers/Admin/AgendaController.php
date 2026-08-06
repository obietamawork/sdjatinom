<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AgendaStatus;
use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAgendaRequest;
use App\Http\Requests\Admin\UpdateAgendaRequest;
use App\Models\Agenda;
use App\Services\Media\ContentImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function __construct(private readonly ContentImageService $contentImageService) {}

    /**
     * Display a listing of the agendas.
     */
    public function index(Request $request): View
    {
        $query = Agenda::with('author');

        // Search by title, slug, or location
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter by status (draft/published)
        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [AgendaStatus::Draft->value, AgendaStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        // Filter by time status (upcoming/ongoing/past)
        $timeStatus = $request->input('time_status');
        $now = now();
        if ($timeStatus === 'upcoming') {
            $query->where('starts_at', '>', $now);
        } elseif ($timeStatus === 'ongoing') {
            $query->where('starts_at', '<=', $now)
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', $now);
                });
        } elseif ($timeStatus === 'past') {
            $query->where(function ($q) use ($now) {
                $q->where('ends_at', '<', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNull('ends_at')
                            ->where('starts_at', '<=', $now);
                    });
            });
        }

        // Filter by featured
        if ($request->filled('is_featured')) {
            $isFeatured = filter_var($request->input('is_featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        $agendas = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.agendas.index', compact('agendas'));
    }

    /**
     * Show the form for creating a new agenda.
     */
    public function create(): View
    {
        return view('admin.agendas.create');
    }

    /**
     * Store a newly created agenda in storage.
     */
    public function store(StoreAgendaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Set author
        $data['author_id'] = $request->user()->id;

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);
        unset($data['image']);

        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'agendas'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === AgendaStatus::Published->value) {
            $data['published_at'] = now();
        } else {
            $data['published_at'] = null;
        }

        Agenda::create($data);

        return redirect()->route('admin.agendas.index')
            ->with('success', 'Agenda berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified agenda.
     */
    public function edit(Agenda $agenda): View
    {
        return view('admin.agendas.edit', compact('agenda'));
    }

    /**
     * Update the specified agenda in storage.
     */
    public function update(UpdateAgendaRequest $request, Agenda $agenda): RedirectResponse
    {
        $data = $request->validated();

        // Do not change author
        unset($data['author_id']);

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $agenda->id);
        unset($data['image']);

        $oldImagePath = $agenda->image_path;
        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'agendas'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === AgendaStatus::Published->value) {
            // Only set published_at if transitioning from draft to published
            if ($agenda->status === AgendaStatus::Draft || $agenda->published_at === null) {
                $data['published_at'] = now();
            }
            // Otherwise keep existing published_at
        } else {
            // Transitioning back to draft clears published_at
            $data['published_at'] = null;
        }

        $agenda->update($data);
        if ($request->hasFile('image')) {
            $this->contentImageService->deletePath($oldImagePath, 'agendas');
        }

        return redirect()->route('admin.agendas.index')
            ->with('success', 'Agenda berhasil diperbarui.');
    }

    /**
     * Remove the specified agenda from storage.
     */
    public function destroy(Agenda $agenda): RedirectResponse
    {
        $agenda->delete();
        $this->contentImageService->delete($agenda, 'agendas');

        return redirect()->route('admin.agendas.index')
            ->with('success', 'Agenda berhasil dihapus.');
    }

    /**
     * Ensure the slug is unique by appending a suffix if needed.
     */
    protected function ensureUniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $original = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug exists in the database, optionally ignoring a record.
     */
    protected function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $query = Agenda::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
