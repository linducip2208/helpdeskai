<?php

namespace App\Http\Controllers;

use App\Models\FeedbackPost;
use App\Models\FeedbackVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        $posts = FeedbackPost::with('user:id,name')
            ->withCount('votes')
            ->when(in_array($status, FeedbackPost::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('is_pinned')
            ->orderByDesc('votes_count')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $votedIds = auth()->check()
            ? FeedbackVote::where('user_id', auth()->id())
                ->whereIn('feedback_post_id', $posts->pluck('id'))
                ->pluck('feedback_post_id')
                ->all()
            : [];

        return view('feedback.index', [
            'posts' => $posts,
            'status' => $status,
            'statuses' => FeedbackPost::STATUSES,
            'votedIds' => $votedIds,
        ]);
    }

    public function show(FeedbackPost $post): View
    {
        $post->load('user:id,name')->loadCount('votes');

        $hasVoted = auth()->check() && $post->votes()->where('user_id', auth()->id())->exists();

        return view('feedback.show', [
            'post' => $post,
            'hasVoted' => $hasVoted,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $post = FeedbackPost::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'status' => 'open',
        ]);

        return redirect()->route('feedback.show', $post)->with('success', 'Feedback submitted.');
    }

    public function vote(Request $request, FeedbackPost $post): RedirectResponse|JsonResponse
    {
        $userId = $request->user()->id;

        $vote = $post->votes()->where('user_id', $userId)->first();

        if ($vote) {
            $vote->delete();
        } else {
            $post->votes()->create(['user_id' => $userId]);
        }

        $count = $post->votes()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => ['voted' => ! $vote, 'votes_count' => $count],
                'message' => $vote ? 'Vote removed.' : 'Vote added.',
            ]);
        }

        return back()->with('success', $vote ? 'Vote removed.' : 'Vote added.');
    }
}
