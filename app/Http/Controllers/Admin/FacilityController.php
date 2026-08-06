<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Models\Facility;
use App\Services\Media\ContentImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function __construct(private readonly ContentImageService $contentImageService) {}

    /**
     * Display a listing of the facilities.
     */
    public function index(Request $request): View
    {
        $query = Facility::query();

        // Search by name, slug, location, or summary
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        // Filter by type
        $type = $request->input('type');
        if ($type && in_array($type, array_map(fn ($case) => $case->value, FacilityType::cases()))) {
            $query->where('type', $type);
        }

        // Filter by condition
        $condition = $request->input('condition');
        if ($condition && in_array($condition, array_map(fn ($case) => $case->value, FacilityCondition::cases()))) {
            $query->where('condition', $condition);
        }

        // Filter by active status
        $active = $request->input('is_active');
        if ($active === '1') {
            $query->where('is_active', true);
        } elseif ($active === '0') {
            $query->where('is_active', false);
        }

        // Filter by public status
        $public = $request->input('is_public');
        if ($public === '1') {
            $query->where('is_public', true);
        } elseif ($public === '0') {
            $query->where('is_public', false);
        }

        $facilities = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.facilities.index', compact('facilities'));
    }

    /**
     * Show the form for creating a new facility.
     */
    public function create(): View
    {
        return view('admin.facilities.create');
    }

    /**
     * Store a newly created facility in storage.
     */
    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);
        unset($data['image']);

        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'facilities'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        Facility::create($data);

        return redirect()->route('admin.facilities.index')
            ->with('success', 'Fasilitas berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified facility.
     */
    public function edit(Facility $facility): View
    {
        return view('admin.facilities.edit', compact('facility'));
    }

    /**
     * Update the specified facility in storage.
     */
    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $facility->id);
        unset($data['image']);

        $oldImagePath = $facility->image_path;
        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'facilities'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        $facility->update($data);
        if ($request->hasFile('image')) {
            $this->contentImageService->deletePath($oldImagePath, 'facilities');
        }

        return redirect()->route('admin.facilities.index')
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    /**
     * Remove the specified facility from storage.
     */
    public function destroy(Facility $facility): RedirectResponse
    {
        $facility->delete();
        $this->contentImageService->delete($facility, 'facilities');

        return redirect()->route('admin.facilities.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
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
        $query = Facility::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
