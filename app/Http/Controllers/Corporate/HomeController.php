<?php

namespace App\Http\Controllers\Corporate;

use App\Http\Controllers\Controller;
use App\Models\Corporate\Faq;
use App\Models\Corporate\Partner;
use App\Models\Corporate\Post;
use App\Services\Corporate\CorporatePublicStatsService;
use App\Services\Corporate\CorporateSiteContentService;
use App\Support\CorporateSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(CorporatePublicStatsService $stats, CorporateSiteContentService $content): View
    {
        return view('corporate.home', [
            'statsSummary' => $stats->summary(),
            'faqs' => Faq::published()->limit(12)->get(),
            'partners' => Partner::published()->limit(24)->get(),
            'latestNews' => Post::published()->orderByDesc('published_at')->limit(3)->get(),
            'brand' => $content->brand(),
            'contact' => $content->contact(),
            'hero' => $content->hero(),
            'siteLogoUrl' => $content->logoUrl(),
            'navItems' => $content->navItems(),
            'searchEnabled' => $content->searchEnabled(),
        ]);
    }

    public function search(Request $request, CorporateSiteContentService $content): View|JsonResponse
    {
        if (! $content->searchEnabled() && ! $request->boolean('json')) {
            abort(404);
        }

        $q = trim((string) $request->query('q', ''));
        $posts = collect();
        if (mb_strlen($q) >= 2) {
            $posts = Post::published()
                ->where(function ($query) use ($q) {
                    $query->where('title', 'like', '%'.$q.'%')
                        ->orWhere('excerpt', 'like', '%'.$q.'%');
                })
                ->orderByDesc('published_at')
                ->limit(20)
                ->get();
        }

        if ($request->boolean('json') || $request->wantsJson()) {
            return response()->json([
                'q' => $q,
                'results' => $posts->map(fn (Post $post) => [
                    'type' => 'ข่าวสาร',
                    'title' => $post->title,
                    'excerpt' => (string) ($post->excerpt ?? ''),
                    'url' => CorporateSite::route('news.show', $post->slug),
                ])->values(),
            ]);
        }

        return view('corporate.search', [
            'q' => $q,
            'posts' => $posts,
            'brand' => $content->brand(),
            'siteLogoUrl' => $content->logoUrl(),
            'navItems' => $content->navItems(),
            'searchEnabled' => $content->searchEnabled(),
            'contact' => $content->contact(),
        ]);
    }

    public function sitemap()
    {
        $posts = Post::published()->orderByDesc('published_at')->limit(500)->get(['slug', 'updated_at', 'published_at']);

        $urls = [
            ['loc' => CorporateSite::url(''), 'priority' => '1.0'],
            ['loc' => CorporateSite::url('operations'), 'priority' => '0.8'],
            ['loc' => CorporateSite::url('news'), 'priority' => '0.8'],
        ];

        foreach ($posts as $post) {
            $urls[] = [
                'loc' => CorporateSite::url('news/'.$post->slug),
                'lastmod' => optional($post->updated_at ?? $post->published_at)->toAtomString(),
                'priority' => '0.6',
            ];
        }

        return response()
            ->view('corporate.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
