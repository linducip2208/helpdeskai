<?php

namespace App\Http\Controllers;

use App\Services\EmailPipingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailWebhookController extends Controller
{
    public function __invoke(Request $request, EmailPipingService $piping): JsonResponse
    {
        $secret = (string) config('helpdesk.inbound.secret');

        if ($secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Inbound email is not configured (EMAIL_INBOUND_SECRET is empty).',
            ], 503);
        }

        $provided = (string) $request->header('X-Email-Webhook-Secret', '');

        if (! hash_equals($secret, $provided)) {
            return response()->json(['success' => false, 'message' => 'Invalid secret.'], 403);
        }

        $validated = $request->validate([
            'from' => 'required|email|max:255',
            'from_name' => 'nullable|string|max:255',
            'to' => 'nullable|string|max:255',
            'subject' => 'nullable|string|max:255',
            'text' => 'nullable|string',
            'body' => 'nullable|string',
            'html' => 'nullable|string',
            'message_id' => 'nullable|string|max:255',
            'in_reply_to' => 'nullable|string|max:255',
            'attachments' => 'nullable|array',
            'headers' => 'nullable|array',
        ]);

        $ticket = $piping->processEmail($validated);

        if (! $ticket) {
            return response()->json(['success' => false, 'message' => 'Email could not be processed.'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => ['ticket_id' => $ticket->id, 'uid' => $ticket->uid],
            'message' => 'Email processed.',
        ], 201);
    }
}
