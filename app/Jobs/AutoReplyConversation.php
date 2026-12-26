<?php

namespace App\Jobs;

use App\Models\AiFeatureConfig;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use App\Services\AiService;
use App\Services\ChatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class AutoReplyConversation implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public int $conversationId,
        public int $messageId,
    ) {}

    public static function maybeDispatch(Conversation $conversation, ConversationMessage $message): void
    {
        if (! AiFeatureConfig::where('feature_key', 'chat.autoreply')->where('is_enabled', true)->exists()) {
            return;
        }

        static::dispatch($conversation->id, $message->id);
    }

    public function handle(AiService $ai, ChatService $chat): void
    {
        $conversation = Conversation::find($this->conversationId);

        if (! $conversation || $conversation->status === 'closed') {
            return;
        }

        $latest = $conversation->messages()->latest('id')->first();

        if (! $latest || $latest->id !== $this->messageId || $latest->sender_type !== 'customer') {
            return;
        }

        $history = $conversation->messages()
            ->whereIn('sender_type', ['customer', 'agent', 'ai'])
            ->orderBy('id')
            ->latest('id')
            ->take(12)
            ->get()
            ->reverse();

        $messages = [[
            'role' => 'system',
            'content' => 'You are a helpful support assistant in a live chat. Reply concisely and accurately. If you do not know the answer, say a human agent will follow up. Do not invent policies or promises.',
        ]];

        foreach ($history as $entry) {
            $messages[] = [
                'role' => $entry->sender_type === 'customer' ? 'user' : 'assistant',
                'content' => $entry->body,
            ];
        }

        try {
            $result = $ai->dispatch('chat.autoreply', $messages, ['temperature' => 0.4]);
        } catch (\Throwable $e) {
            Log::warning('Chat auto-reply failed.', ['conversation_id' => $this->conversationId, 'error' => $e->getMessage()]);

            return;
        }

        $content = trim((string) ($result['content'] ?? ''));

        if ($content === '') {
            return;
        }

        $authorId = $conversation->assigned_to
            ?: User::role('admin')->where('is_active', true)->value('id')
            ?: $conversation->user_id;

        $author = User::find($authorId);

        if (! $author) {
            return;
        }

        $aiMessage = $conversation->messages()->create([
            'user_id' => $author->id,
            'body' => mb_substr($content, 0, 10000),
            'type' => 'text',
            'sender_type' => 'ai',
        ]);

        $conversation->update(['last_message_at' => now()]);
        $chat->broadcast($aiMessage);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Auto-reply job failed.', [
            'conversation_id' => $this->conversationId,
            'message_id' => $this->messageId,
            'error' => $e->getMessage(),
        ]);
    }
}
