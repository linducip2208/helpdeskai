<?php

namespace App\Services;

use App\Events\ConversationMessageSent;
use App\Jobs\AutoReplyConversation;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ChatService
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'zip'];

    public function postMessage(Conversation $conversation, User $author, string $senderType, ?string $body, ?UploadedFile $file = null): ConversationMessage
    {
        $text = trim((string) $body);
        $type = 'text';
        $metadata = null;

        if ($file && $file->isValid()) {
            $extension = strtolower($file->getClientOriginalExtension());
            abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 422, 'File type not allowed.');
            abort_if($file->getSize() > 5 * 1024 * 1024, 422, 'File is too large (max 5 MB).');

            $storedName = (string) Str::uuid().($extension !== '' ? '.'.$extension : '');
            $path = $file->storeAs('chat/'.$conversation->id, $storedName, 'local');

            abort_if($path === false, 500, 'File could not be stored.');

            $type = 'file';
            $metadata = [
                'file_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'path' => $path,
            ];

            if ($text === '') {
                $text = $metadata['file_name'];
            }
        }

        abort_if($text === '' && $type !== 'file', 422, 'Message body is required.');

        $message = $conversation->messages()->create([
            'user_id' => $author->id,
            'body' => mb_substr($text, 0, 10000),
            'type' => $type,
            'sender_type' => $senderType,
            'metadata' => $metadata,
        ]);

        $conversation->update(['last_message_at' => now()]);

        $this->broadcast($message);

        if ($senderType === 'customer') {
            AutoReplyConversation::maybeDispatch($conversation, $message);
        }

        return $message;
    }

    public function systemMessage(Conversation $conversation, string $text, ?int $actorId = null): ConversationMessage
    {
        $authorId = $actorId ?? $conversation->assigned_to ?? $conversation->user_id;

        $message = $conversation->messages()->create([
            'user_id' => $authorId,
            'body' => $text,
            'type' => 'system',
            'sender_type' => 'system',
        ]);

        $conversation->update(['last_message_at' => now()]);
        $this->broadcast($message);

        return $message;
    }

    public function markRead(Conversation $conversation, string $readerType): void
    {
        if ($readerType === 'staff') {
            $conversation->messages()
                ->where('sender_type', 'customer')
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return;
        }

        $conversation->messages()
            ->whereIn('sender_type', ['agent', 'ai'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function broadcast(ConversationMessage $message): void
    {
        broadcast(new ConversationMessageSent($message->conversation_id, $this->payload($message)))->toOthers();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(ConversationMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'type' => $message->type,
            'sender_type' => $message->sender_type,
            'file_name' => $message->metadata['file_name'] ?? null,
            'user_name' => $message->user?->name,
            'created_at' => $message->created_at?->format('H:i'),
        ];
    }
}
