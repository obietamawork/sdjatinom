<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffMemberRequest;
use App\Http\Requests\Admin\UpdateStaffMemberRequest;
use App\Models\StaffMember;
use App\Services\Media\ContentImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffMemberController extends Controller
{
    public function __construct(private readonly ContentImageService $contentImageService) {}

    /**
     * Display a listing of the staff members.
     */
    public function index(Request $request): View
    {
        $query = StaffMember::query();

        // Search by name, slug, position, or subject/duty
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhere('subject_or_duty', 'like', "%{$search}%");
            });
        }

        // Filter by type (teacher/staff)
        $type = $request->input('type');
        if (in_array($type, ['teacher', 'staff'])) {
            $query->where('type', $type);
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

        $staffMembers = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('admin.staff-members.index', compact('staffMembers'));
    }

    /**
     * Show the form for creating a new staff member.
     */
    public function create(): View
    {
        return view('admin.staff-members.create');
    }

    /**
     * Store a newly created staff member in storage.
     */
    public function store(StoreStaffMemberRequest $request): RedirectResponse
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
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'staff-members'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        StaffMember::create($data);

        return redirect()->route('admin.staff-members.index')
            ->with('success', 'Profil guru atau staf berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified staff member.
     */
    public function edit(StaffMember $staffMember): View
    {
        return view('admin.staff-members.edit', compact('staffMember'));
    }

    /**
     * Update the specified staff member in storage.
     */
    public function update(UpdateStaffMemberRequest $request, StaffMember $staffMember): RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $staffMember->id);
        unset($data['image']);

        $oldImagePath = $staffMember->image_path;
        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'staff-members'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        $staffMember->update($data);
        if ($request->hasFile('image')) {
            $this->contentImageService->deletePath($oldImagePath, 'staff-members');
        }

        return redirect()->route('admin.staff-members.index')
            ->with('success', 'Profil guru atau staf berhasil diperbarui.');
    }

    /**
     * Remove the specified staff member from storage.
     */
    public function destroy(StaffMember $staffMember): RedirectResponse
    {
        $staffMember->delete();
        $this->contentImageService->delete($staffMember, 'staff-members');

        return redirect()->route('admin.staff-members.index')
            ->with('success', 'Profil guru atau staf berhasil dihapus.');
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
        $query = StaffMember::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
