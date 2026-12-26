<?php

namespace App\Http\Controllers\User;

use App\Events\ConversationTyping;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    public function __construct(protected ChatService $chat) {}

    public function index(): View
    {
        $conversations = Conversation::with(['user', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereIn('sender_type', ['agent', 'ai'])->whereNull('read_at')])
            ->where('user_id', auth()->id())
            ->latest('last_message_at')
            ->get();

        return view('user.conversations.index', ['conversations' => $conversations]);
    }

    public function show(Conversation $conversation): View
    {
        abort_unless($conversation->user_id === auth()->id(), 403);

        $this->chat->markRead($conversation, 'customer');

        $messages = $conversation->messages()
            ->with('user')
            ->orderBy('created_at')
            ->get();

        return view('user.conversations.show', [
            'conversation' => $conversation->load('user'),
            'messages' => $messages,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $conversation = Conversation::firstOrCreate(
            ['user_id' => auth()->id(), 'status' => 'open'],
            ['subject' => 'Support chat', 'last_message_at' => now()]
        );

        return redirect()->route('user.conversations.show', $conversation);
    }

    public function message(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'body' => 'nullable|string|max:10000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        if (blank($validated['body'] ?? null) && ! $request->hasFile('attachment')) {
            return back()->withErrors(['body' => 'Message or attachment is required.'])->withInput();
        }

        $this->chat->postMessage($conversation, $request->user(), 'customer', $validated['body'] ?? null, $request->file('attachment'));

        return redirect()->back();
    }

    public function typing(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === auth()->id(), 403);

        broadcast(new ConversationTyping($conversation->id, $request->user()->name, 'customer'))->toOthers();

        return response()->noContent();
    }

    public function download(Conversation $conversation, ConversationMessage $message): StreamedResponse
    {
        abort_unless($conversation->user_id === auth()->id(), 403);
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($message->type === 'file' && ! empty($message->metadata['path']), 404);
        abort_unless(Storage::disk('local')->exists($message->metadata['path']), 404);

        return Storage::disk('local')->download($message->metadata['path'], $message->metadata['file_name'] ?? 'attachment');
    }
}
