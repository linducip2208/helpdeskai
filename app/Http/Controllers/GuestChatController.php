<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class GuestChatController extends Controller
{
    public function __construct(protected ChatService $chat) {}

    public function index(Request $request): View
    {
        $conversation = $this->resolveConversation($request);

        return view('chat.guest', [
            'conversation' => $conversation,
            'messages' => $conversation->messages()->with('user')->orderBy('id')->get(),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $conversation = $this->resolveConversation($request);

        $validated = $request->validate([
            'body' => 'required|string|max:10000',
        ]);

        $this->chat->postMessage($conversation, $conversation->user, 'customer', $validated['body']);

        return redirect()->route('chat.guest');
    }

    public function messages(Request $request): JsonResponse
    {
        $conversation = $this->resolveConversation($request);

        $messages = $conversation->messages()->with('user')->orderBy('id')->get()->map(fn ($message) => [
            'id' => $message->id,
            'body' => $message->body,
            'type' => $message->type,
            'sender_type' => $message->sender_type,
            'file_name' => $message->metadata['file_name'] ?? null,
            'user_name' => $message->user?->name,
            'created_at' => $message->created_at?->format('H:i'),
        ]);

        return response()->json(['success' => true, 'data' => $messages]);
    }

    private function resolveConversation(Request $request): Conversation
    {
        $id = $request->session()->get('guest_conversation_id');

        if ($id && $conversation = Conversation::find($id)) {
            return $conversation;
        }

        $guest = User::create([
            'name' => 'Guest '.Str::upper(Str::random(4)),
            'email' => 'guest-'.Str::lower(Str::random(14)).'@chat.local',
            'password' => Hash::make(Str::random(32)),
        ]);

        if (Role::where('name', 'customer')->exists()) {
            $guest->assignRole('customer');
        }
        $guest->forceFill(['role' => 'customer', 'is_active' => true])->saveQuietly();

        $conversation = Conversation::create([
            'user_id' => $guest->id,
            'subject' => 'Guest chat',
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->chat->systemMessage($conversation, 'Conversation started');

        $request->session()->put('guest_conversation_id', $conversation->id);

        return $conversation;
    }
}
