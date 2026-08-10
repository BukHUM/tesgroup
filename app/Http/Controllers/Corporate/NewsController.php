<?php

namespace App\Http\Controllers\Corporate;

use App\Http\Controllers\Controller;
use App\Models\Corporate\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Post::published()
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('corporate.news.index', [
            'posts' => $posts,
            'brand' => config('corporate.brand'),
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::published()->where('slug', $slug)->firstOrFail();

        $related = Post::published()
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('corporate.news.show', [
            'post' => $post,
            'related' => $related,
            'brand' => config('corporate.brand'),
        ]);
    }
}
