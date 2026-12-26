<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatOpsService
{
    /**
     * Mirror helpdesk events to configured Slack / Microsoft Teams webhooks.
     */
    public function notify(string $event, Ticket $ticket, ?string $message = null): void
    {
        $slack = (string) config('services.chatops.slack_webhook');
        $teams = (string) config('services.chatops.teams_webhook');

        if ($slack === '' && $teams === '') {
            return;
        }

        $text = $message ?? sprintf('[%s] %s - %s', $event, $ticket->uid, $ticket->subject);

        if ($ticket->exists) {
            $text .= ' '.route('admin.tickets.show', $ticket);
        }

        try {
            if ($slack !== '') {
                Http::timeout(3)->post($slack, ['text' => $text]);
            }

            if ($teams !== '') {
                Http::timeout(3)->post($teams, [
                    '@type' => 'MessageCard',
                    '@context' => 'https://schema.org/extensions',
                    'summary' => $event,
                    'themeColor' => '0076D7',
                    'text' => $text,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('ChatOps notification failed.', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }
}
