<?php

namespace App\Jobs;

use App\Models\AiFeatureConfig;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\AiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class PredictTicketSla implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(public int $ticketId) {}

    public static function maybeDispatch(Ticket $ticket): void
    {
        if (! AiFeatureConfig::where('feature_key', 'ticket.predict')->where('is_enabled', true)->exists()) {
            return;
        }

        static::dispatch($ticket->id);
    }

    public function handle(AiService $ai): void
    {
        $ticket = Ticket::with(['department', 'category'])->find($this->ticketId);

        if (! $ticket || $ticket->isResolved()) {
            return;
        }

        $messages = [
            [
                'role' => 'system',
                'content' => 'You predict support ticket resolution time from its details and priority. Output ONLY compact JSON, no prose, no markdown: {"resolution_minutes":<integer 5-43200>,"confidence":<0.0-1.0>,"reason":"<short reason>"}.',
            ],
            [
                'role' => 'user',
                'content' => "Subject: {$ticket->subject}\nPriority: {$ticket->priority}\nDepartment: ".($ticket->department->name ?? 'General')."\nCategory: ".($ticket->category->name ?? 'General')."\n\nBody:\n".mb_substr((string) $ticket->body, 0, 3000),
            ],
        ];

        try {
            $result = $ai->dispatch('ticket.predict', $messages, ['temperature' => 0.2]);
        } catch (\Throwable $e) {
            Log::warning('SLA prediction failed.', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);

            return;
        }

        if (empty($result['content'])) {
            return;
        }

        $content = trim((string) $result['content']);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $content, $m)) {
            $content = trim($m[1]);
        }
        if (preg_match('/\{[\s\S]*\}/', $content, $m)) {
            $content = $m[0];
        }

        $parsed = json_decode($content, true);

        if (! is_array($parsed)) {
            return;
        }

        $minutes = (int) ($parsed['resolution_minutes'] ?? 0);
        $confidence = $parsed['confidence'] ?? null;

        if ($minutes < 5 || $minutes > 43200 || ! is_numeric($confidence) || (float) $confidence < 0 || (float) $confidence > 1) {
            return;
        }

        $prediction = [
            'resolution_minutes' => $minutes,
            'confidence' => round((float) $confidence, 2),
            'reason' => mb_substr((string) ($parsed['reason'] ?? ''), 0, 255),
            'provider' => $result['provider'] ?? null,
            'model' => $result['model'] ?? null,
            'predicted_at' => now()->toIso8601String(),
        ];

        $updates = ['ai_sla_prediction' => $prediction];
        $threshold = (float) Setting::get('ai.predict_confidence_threshold', 0.5);

        if ($prediction['confidence'] >= $threshold) {
            $updates['sla_due_at'] = ($ticket->created_at ?? now())->copy()->addMinutes($minutes);
            $prediction['applied'] = true;
        } else {
            $prediction['applied'] = false;
        }

        $updates['ai_sla_prediction'] = $prediction;
        $ticket->update($updates);
    }
}
