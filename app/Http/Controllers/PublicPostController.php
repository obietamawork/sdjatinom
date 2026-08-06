<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicPostController extends Controller
{
    /**
     * Display a listing of published posts.
     */
    public function index()
    {
        $posts = Post::with(['category', 'author'])
            ->whereHas('category', function ($query) {
                $query->active();
            })
            ->published()
            ->latestPublished()
            ->paginate(12);

        return view('posts.index', compact('posts'));
    }

    /**
     * Display the specified post.
     */
    public function show(Post $post)
    {
        if (! $post->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        $post->load(['category', 'author']);

        // Related posts: same category, published, not current, max 3
        $relatedPosts = Post::with(['category', 'author'])
            ->where('id', '!=', $post->id)
            ->where('category_id', $post->category_id)
            ->whereHas('category', fn ($q) => $q->active())
            ->published()
            ->latestPublished()
            ->take(3)
            ->get();

        return view('posts.show', compact('post', 'relatedPosts'));
    }

    /**
     * Display posts filtered by category.
     */
    public function category(Category $category)
    {
        if (! $category->is_active) {
            throw new NotFoundHttpException;
        }

        $posts = Post::with(['category', 'author'])
            ->where('category_id', $category->id)
            ->published()
            ->latestPublished()
            ->paginate(12);

        return view('posts.index', compact('posts', 'category'));
    }
}
