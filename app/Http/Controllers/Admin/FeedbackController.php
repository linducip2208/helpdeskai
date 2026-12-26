<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $posts = FeedbackPost::with('user:id,name')
            ->withCount('votes')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.feedback.index', [
            'posts' => $posts,
            'statuses' => FeedbackPost::STATUSES,
        ]);
    }

    public function update(Request $request, FeedbackPost $post): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', FeedbackPost::STATUSES)],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $post->update([
            'status' => $validated['status'],
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return back()->with('success', 'Feedback updated.');
    }

    public function destroy(FeedbackPost $post): RedirectResponse
    {
        $post->delete();

        return back()->with('success', 'Feedback deleted.');
    }
}
