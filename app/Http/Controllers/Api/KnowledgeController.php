<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KnowledgeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $articles = KnowledgeArticle::with('category')
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->when($request->search, fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                    ->orWhere('content', 'like', "%{$request->search}%");
            }))
            ->latest()
            ->paginate(min((int) ($request->per_page ?? 15), 100));

        return response()->json([
            'success' => true,
            'data' => $articles,
            'message' => 'Articles retrieved.',
        ]);
    }

    public function show(KnowledgeArticle $article): JsonResponse
    {
        abort_unless(
            ($article->status === 'published' && $article->visibility === 'public')
                || request()->user()?->hasRole(['super-admin', 'admin', 'manager', 'agent']),
            404
        );

        $article->load(['category', 'user']);
        $article->increment('view_count');

        return response()->json([
            'success' => true,
            'data' => $article,
            'message' => 'Article retrieved.',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:2|max:200']);

        $like = '%'.$request->q.'%';

        $articles = KnowledgeArticle::with('category:id,name')
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)->orWhere('content', 'like', $like);
            })
            ->latest()
            ->paginate(min((int) ($request->per_page ?? 15), 100));

        return response()->json([
            'success' => true,
            'data' => $articles,
            'message' => 'Search completed.',
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = KnowledgeCategory::where('is_active', true)
            ->withCount('articles')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories,
            'message' => 'Categories retrieved.',
        ]);
    }

    public function categoryArticles(KnowledgeCategory $category): JsonResponse
    {
        abort_unless(
            $category->is_active
                || request()->user()->hasRole(['super-admin', 'admin', 'manager', 'agent']),
            404
        );

        $articles = $category->articles()
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $articles,
            'message' => 'Category articles retrieved.',
        ]);
    }
}
