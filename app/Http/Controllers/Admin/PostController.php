<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Services\Media\ContentImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly ContentImageService $contentImageService) {}

    /**
     * Display a listing of the posts.
     */
    public function index(Request $request): View
    {
        $query = Post::with(['category', 'author']);

        // Search by title or slug
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Filter by status
        $filterStatus = $request->input('status');
        if (in_array($filterStatus, [PostStatus::Draft->value, PostStatus::Published->value])) {
            $query->where('status', $filterStatus);
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        // Filter by featured
        if ($request->filled('is_featured')) {
            $isFeatured = filter_var($request->input('is_featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        $posts = $query->latest('updated_at')->paginate(15)->withQueryString();

        $categories = Category::ordered()->get();

        return view('admin.posts.index', compact('posts', 'categories'));
    }

    /**
     * Show the form for creating a new post.
     */
    public function create(): View
    {
        $categories = Category::active()->ordered()->get();

        return view('admin.posts.create', compact('categories'));
    }

    /**
     * Store a newly created post in storage.
     */
    public function store(StorePostRequest $request): RedirectResponse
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
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'posts'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === PostStatus::Published->value) {
            $data['published_at'] = now();
        } else {
            $data['published_at'] = null;
        }

        Post::create($data);

        return redirect()->route('admin.posts.index')
            ->with('success', 'Berita berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified post.
     */
    public function edit(Post $post): View
    {
        // Load all categories, not only active, so the post's current
        // inactive category still appears in the dropdown.
        $categories = Category::ordered()->get();

        return view('admin.posts.edit', compact('post', 'categories'));
    }

    /**
     * Update the specified post in storage.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $data = $request->validated();

        // Do not change author
        unset($data['author_id']);

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug'], $post->id);
        unset($data['image']);

        $oldImagePath = $post->image_path;
        if ($request->hasFile('image')) {
            try {
                $data = array_merge($data, $this->contentImageService->store($request->file('image'), 'posts'));
            } catch (ImageProcessingException $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Handle publication logic
        if ($data['status'] === PostStatus::Published->value) {
            // Only set published_at if transitioning from draft to published
            if ($post->status === PostStatus::Draft || $post->published_at === null) {
                $data['published_at'] = now();
            }
            // Otherwise keep existing published_at
        } else {
            // Transitioning back to draft clears published_at
            $data['published_at'] = null;
        }

        $post->update($data);
        if ($request->hasFile('image')) {
            $this->contentImageService->deletePath($oldImagePath, 'posts');
        }

        return redirect()->route('admin.posts.index')
            ->with('success', 'Berita berhasil diperbarui.');
    }

    /**
     * Remove the specified post from storage.
     */
    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();
        $this->contentImageService->delete($post, 'posts');

        return redirect()->route('admin.posts.index')
            ->with('success', 'Berita berhasil dihapus.');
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
        $query = Post::where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
