<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KbGapSuggestion;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KbGapController extends Controller
{
    public function index(Request $request): View
    {
        $gaps = KbGapSuggestion::query()
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.kb-gaps.index', [
            'gaps' => $gaps,
        ]);
    }

    public function dismiss(KbGapSuggestion $gap): RedirectResponse
    {
        $gap->update(['status' => 'dismissed']);

        return back()->with('success', 'Suggestion dismissed.');
    }

    public function createArticle(KbGapSuggestion $gap, Request $request): RedirectResponse
    {
        $category = KnowledgeCategory::where('is_active', true)->orderBy('sort_order')->orderBy('id')->first();

        if (! $category) {
            return back()->with('error', 'Create a knowledge base category first.');
        }

        $title = $gap->suggested_title;
        $slug = Str::slug($title);
        if (KnowledgeArticle::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(5));
        }

        $article = KnowledgeArticle::create([
            'title' => $title,
            'slug' => $slug,
            'category_id' => $category->id,
            'user_id' => $request->user()->id,
            'content' => "## {$title}\n\n".($gap->reason ? "> Detected gap: {$gap->reason}\n\n" : '').'Write the article content here.',
            'status' => 'draft',
            'language' => app()->getLocale(),
            'visibility' => 'public',
            'tags' => [],
        ]);

        $gap->update(['status' => 'converted']);

        return redirect()->route('admin.knowledge.edit', $article)->with('success', 'Draft article created from suggestion.');
    }
}
