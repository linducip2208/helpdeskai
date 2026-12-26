<?php

namespace App\Http\Controllers;

use App\Models\KbSearch;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Services\KnowledgeRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeBaseController extends Controller
{
    public function index(): View
    {
        $categories = KnowledgeCategory::where('is_active', true)
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')->where('visibility', 'public')])
            ->orderBy('sort_order')
            ->get();

        $featuredArticles = KnowledgeArticle::with('category')
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->where('is_featured', true)
            ->latest()
            ->take(6)
            ->get();

        return view('knowledge-base.index', [
            'categories' => $categories,
            'featuredArticles' => $featuredArticles,
        ]);
    }

    public function category(string $slug): View
    {
        $category = KnowledgeCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $articles = $category->articles()
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->latest()
            ->paginate(15);

        return view('knowledge-base.category', [
            'category' => $category->load('parent'),
            'articles' => $articles,
        ]);
    }

    public function show(string $slug): View
    {
        $article = KnowledgeArticle::where('slug', $slug)
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->firstOrFail();

        $article->load(['category', 'user']);
        $article->increment('view_count');

        $relatedArticles = KnowledgeArticle::where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->latest()
            ->take(5)
            ->get();

        return view('knowledge-base.show', [
            'article' => $article,
            'relatedArticles' => $relatedArticles,
        ]);
    }

    public function search(Request $request): View
    {
        $query = $request->get('q');
        $results = collect();

        if ($query) {
            $results = KnowledgeArticle::with('category')
                ->where('status', 'published')
                ->where('visibility', 'public')
                ->where(function ($q) use ($query) {
                    $q->where('title', 'like', "%{$query}%")
                        ->orWhere('content', 'like', "%{$query}%");
                })
                ->latest()
                ->paginate(15)
                ->withQueryString();

            KbSearch::create([
                'query' => mb_substr($query, 0, 191),
                'results_count' => $results->total(),
                'language' => app()->getLocale(),
                'user_id' => auth()->id(),
            ]);
        }

        return view('knowledge-base.search', [
            'query' => $query,
            'results' => $results,
        ]);
    }

    public function aiSearch(Request $request, KnowledgeRagService $rag): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'data' => ['articles' => [], 'keywords' => []],
                'message' => 'Query too short.',
            ]);
        }

        $language = in_array($request->query('language'), ['en', 'id'], true) ? (string) $request->query('language') : null;
        $result = $rag->aiSearch($query, 8, $language);

        $articles = collect($result['hits'])->map(fn ($hit) => [
            'id' => $hit['article']->id,
            'title' => $hit['article']->title,
            'slug' => $hit['article']->slug,
            'score' => $hit['score'],
        ])->values();

        return response()->json([
            'success' => true,
            'data' => ['articles' => $articles, 'keywords' => $result['keywords']],
            'message' => 'AI search completed.',
        ]);
    }
}
