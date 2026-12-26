<?php

namespace App\Http\Controllers\Admin;

use App\Events\ConversationTyping;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ChatService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    public function __construct(
        protected ChatService $chat,
        protected TicketService $tickets,
    ) {}

    public function index(Request $request): View
    {
        $conversations = Conversation::with(['user', 'assignedTo', 'lastMessage'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->search, fn ($q) => $q->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$request->search}%")))
            ->withCount([
                'messages',
                'messages as unread_count' => fn ($q) => $q->where('sender_type', 'customer')->whereNull('read_at'),
            ])
            ->latest('last_message_at')
            ->paginate($request->per_page ?? 25)
            ->withQueryString();

        return view('admin.conversations.index', [
            'conversations' => $conversations,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function show(Conversation $conversation): View
    {
        $this->chat->markRead($conversation, 'staff');

        $conversation->load(['user', 'assignedTo', 'convertedTicket', 'messages.user']);

        $conversation->setRelation('messages', $conversation->messages->sortBy('id')->values());

        return view('admin.conversations.show', [
            'conversation' => $conversation,
            'messages' => $conversation->messages,
            'agents' => User::whereHas('roles', fn ($q) => $q->where('name', 'agent'))->get(['id', 'name']),
        ]);
    }

    public function reply(Request $request, Conversation $conversation): RedirectResponse
    {
        $validated = $request->validate([
            'body' => 'nullable|string|max:10000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        if (blank($validated['body'] ?? null) && ! $request->hasFile('attachment')) {
            return back()->withErrors(['body' => 'Message or attachment is required.'])->withInput();
        }

        $message = $this->chat->postMessage($conversation, $request->user(), 'agent', $validated['body'] ?? null, $request->file('attachment'));

        $conversation->update(['status' => 'open']);

        ActivityLogService::logCustom($request->user()->id, 'conversation_reply', ConversationMessage::class, $message->id, "Reply to conversation #{$conversation->id}");

        return back()->with('success', 'Reply sent.');
    }

    public function typing(Request $request, Conversation $conversation)
    {
        broadcast(new ConversationTyping($conversation->id, $request->user()->name, 'agent'))->toOthers();

        return response()->noContent();
    }

    public function convert(Request $request, Conversation $conversation): RedirectResponse
    {
        if ($conversation->converted_ticket_id) {
            return back()->with('error', 'This conversation was already converted to a ticket.');
        }

        $conversation->load(['user', 'messages.user']);

        $speakers = [
            'customer' => 'Customer',
            'agent' => 'Agent',
            'ai' => 'AI Assistant',
            'system' => 'System',
        ];

        $transcript = $conversation->messages
            ->sortBy('id')
            ->map(function (ConversationMessage $message) use ($speakers) {
                $speaker = $speakers[$message->sender_type] ?? 'Customer';
                if ($message->sender_type === 'agent' && $message->user) {
                    $speaker .= ' ('.$message->user->name.')';
                }
                $suffix = $message->type === 'file' ? ' [File: '.($message->metadata['file_name'] ?? 'attachment').']' : '';

                return $speaker.': '.$message->body.$suffix;
            })
            ->implode("\n\n");

        $subject = trim((string) ($conversation->subject ?: 'Chat with '.($conversation->user->name ?? 'Customer')));

        $ticket = $this->tickets->createTicket([
            'user_id' => $conversation->user_id,
            'subject' => mb_substr($subject, 0, 255),
            'body' => $transcript !== '' ? $transcript : 'Chat transcript (no messages).',
            'department_id' => $conversation->user->department_id ?? Department::where('is_active', true)->orderBy('id')->value('id'),
            'assigned_to' => $conversation->assigned_to,
            'priority' => 'medium',
            'source' => 'chat',
            'language' => $conversation->user->language ?? null,
        ]);

        $conversation->update(['converted_ticket_id' => $ticket->id]);
        $this->chat->systemMessage($conversation, "Converted to ticket {$ticket->uid}", $request->user()->id);

        ActivityLogService::logCustom($request->user()->id, 'conversation_converted', Conversation::class, $conversation->id, "Converted to {$ticket->uid}");

        return redirect()->route('admin.tickets.show', $ticket)->with('success', "Conversation converted to ticket {$ticket->uid}.");
    }

    public function download(Conversation $conversation, ConversationMessage $message): StreamedResponse
    {
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($message->type === 'file' && ! empty($message->metadata['path']), 404);

        abort_unless(Storage::disk('local')->exists($message->metadata['path']), 404);

        return Storage::disk('local')->download($message->metadata['path'], $message->metadata['file_name'] ?? 'attachment');
    }

    public function create(): View
    {
        return view('admin.conversations.create', [
            'customers' => User::whereHas('roles', fn ($q) => $q->where('name', 'customer'))->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'subject' => 'nullable|string|max:191',
            'body' => 'required|string',
        ]);

        $conversation = Conversation::create([
            'user_id' => $validated['user_id'],
            'subject' => $validated['subject'] ?? null,
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->chat->systemMessage($conversation, 'Conversation started', $request->user()->id);

        $conversation->messages()->create([
            'user_id' => $validated['user_id'],
            'body' => $validated['body'],
            'type' => 'text',
            'sender_type' => 'customer',
        ]);

        ActivityLogService::logCustom($request->user()->id, 'conversation_create', Conversation::class, $conversation->id, "Conversation #{$conversation->id}");

        return redirect()->route('admin.conversations.show', $conversation)->with('success', 'Conversation created.');
    }

    public function destroy(Conversation $conversation): RedirectResponse
    {
        $id = $conversation->id;
        $conversation->delete();
        ActivityLogService::logCustom(auth()->id(), 'conversation_delete', Conversation::class, $id, "Conversation #{$id}");

        return redirect()->route('admin.conversations.index')->with('success', 'Conversation deleted.');
    }
}
