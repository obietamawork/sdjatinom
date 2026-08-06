<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAchievementRequest;
use App\Http\Requests\Admin\UpdateAchievementRequest;
use App\Models\Achievement;
use App\Services\Media\ContentImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function __construct(private readonly ContentImageService $contentImageService) {}

    /**
     * Display a listing of the achievements.
     */
    public function index(Request $request): View
    {
        $query = Achievement::query();

        // Search by title, slug, recipient name, or organizer
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('organizer', 'like', "%{$search}%");
            });
        }

        // Filter by category
        $category = $request->input('category');
        if ($category && in_array($category, array_map(fn ($case) => $case->value, AchievementCategory::cases()))) {
            $query->where('category', $category);
        }

        // Filter by level
        $level = $request->input('level');
        if ($level && in_array($level, array_map(fn ($case) => $case->value, AchievementLevel::cases()))) {
            $query->where('level', $level);
        }

        // Filter by recipient type
        $recipientType = $request->input('recipient_type');
        if ($recipientType && in_array($recipientType, array_map(fn ($case) => $case->value, AchievementRecipientType::cases()))) {
            $query->where('recipient_type', $recipientType);
        }

        // Filter by status
        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [AchievementStatus::Draft->value, AchievementStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        // Filter by featured
        if ($request->filled('is_featured')) {
            $isFeatured = filter_var($request->input('is_featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        // Filter by public status
        $public = $request->input('is_public');
        if ($public === '1') {
            $query->where('is_public', true);
        } elseif ($public === '0') {
            $query->where('is_public', false);
        }

        $achievements = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.achievements.index', compact('achievements'));
    }

    /**
     * Show the form for creating a new achievement.
     */
    public function create(): View
    {
        return view('admin.achievements.create');
    }

    /**
     * Store a newly created achievement in storage.
     */
    public function store(StoreAchievementRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);
        unset($data['image']);

        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'achievements'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === AchievementStatus::Published->value) {
            $data['published_at'] = now();
        } else {
            $data['published_at'] = null;
        }

        Achievement::create($data);

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Prestasi berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified achievement.
     */
    public function edit(Achievement $achievement): View
    {
        return view('admin.achievements.edit', compact('achievement'));
    }

    /**
     * Update the specified achievement in storage.
     */
    public function update(UpdateAchievementRequest $request, Achievement $achievement): RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $achievement->id);
        unset($data['image']);

        $oldImagePath = $achievement->image_path;
        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'achievements'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === AchievementStatus::Published->value) {
            // Only set published_at if transitioning from draft to published
            if ($achievement->status === AchievementStatus::Draft || $achievement->published_at === null) {
                $data['published_at'] = now();
            }
            // Otherwise keep existing published_at
        } else {
            // Transitioning back to draft clears published_at
            $data['published_at'] = null;
        }

        $achievement->update($data);
        if ($request->hasFile('image')) {
            $this->contentImageService->deletePath($oldImagePath, 'achievements');
        }

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Prestasi berhasil diperbarui.');
    }

    /**
     * Remove the specified achievement from storage.
     */
    public function destroy(Achievement $achievement): RedirectResponse
    {
        $achievement->delete();
        $this->contentImageService->delete($achievement, 'achievements');

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Prestasi berhasil dihapus.');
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
        $query = Achievement::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
