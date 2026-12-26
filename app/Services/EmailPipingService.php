<?php

namespace App\Services;

use App\Models\Department;
use App\Models\EmailLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

class EmailPipingService
{
    public function __construct(
        protected TicketService $ticketService,
    ) {}

    public function processEmail(array $rawEmail): ?Ticket
    {
        $log = EmailLog::create([
            'from_email' => $rawEmail['from'] ?? 'unknown',
            'from_name' => $rawEmail['from_name'] ?? null,
            'to_email' => $rawEmail['to'] ?? (string) config('mail.from.address'),
            'subject' => $rawEmail['subject'] ?? 'No Subject',
            'body_plain' => $rawEmail['text'] ?? $rawEmail['body'] ?? null,
            'body_html' => $rawEmail['html'] ?? null,
            'message_id' => $rawEmail['message_id'] ?? null,
            'in_reply_to' => $rawEmail['in_reply_to'] ?? null,
            'headers' => $rawEmail['headers'] ?? null,
            'direction' => 'inbound',
            'status' => 'received',
            'attachments_count' => count($rawEmail['attachments'] ?? []),
        ]);

        try {
            $ticket = $this->parseAndDispatch($rawEmail, $log);

            $log->update([
                'status' => 'parsed',
                'ticket_id' => $ticket?->id,
                'reply_id' => $log->reply_id,
            ]);

            return $ticket;
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function parseAndDispatch(array $rawEmail, EmailLog $log): ?Ticket
    {
        $fromEmail = strtolower(trim($rawEmail['from'] ?? ''));
        $subject = trim($rawEmail['subject'] ?? '') ?: 'No Subject';
        $body = $rawEmail['body'] ?? $rawEmail['text'] ?? '';

        if (! $fromEmail || ! filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Missing or invalid "from" email address');
        }

        $user = User::where('email', $fromEmail)->first();

        if (! $user) {
            $user = User::create([
                'name' => substr($rawEmail['from_name'] ?? explode('@', $fromEmail)[0], 0, 255),
                'email' => $fromEmail,
                'password' => bcrypt(Str::random(32)),
            ]);
            if (Role::where('name', 'customer')->exists()) {
                $user->assignRole('customer');
            }
            $user->forceFill(['role' => 'customer'])->saveQuietly();

            app(WebhookService::class)->dispatchGeneric('customer.created', [
                'customer' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            ], 'customer-'.$user->id);
        }

        if (preg_match('/\[([A-Z]+-[A-Z0-9]+)\]/', $subject, $matches)) {
            $ticket = Ticket::where('uid', $matches[1])->first();

            if ($ticket) {
                $isParticipant = $user->id === $ticket->user_id
                    || ($ticket->assigned_to && $user->id === $ticket->assigned_to)
                    || $user->hasRole(['admin', 'manager', 'agent']);

                if (! $isParticipant) {
                    $log->reply_id = null;
                } else {
                    $reply = $this->ticketService->addReply($ticket, $user->id, $body, false);
                    $log->reply_id = $reply->id;

                    return $ticket;
                }
            }
        }

        return $this->ticketService->createTicket([
            'user_id' => $user->id,
            'subject' => substr($subject, 0, 255),
            'body' => $body,
            'department_id' => $this->resolveDepartmentId((string) ($rawEmail['to'] ?? '')),
            'priority' => 'medium',
            'source' => 'email',
        ]);
    }

    /**
     * Route new inbound tickets by recipient mailbox. The map lives in
     * config/helpdesk.php (`inbound.mailboxes`): email => department name or id.
     */
    private function resolveDepartmentId(string $to): ?int
    {
        $mailboxes = (array) config('helpdesk.inbound.mailboxes', []);
        $target = strtolower(trim($to));

        if (preg_match('/<([^>]+)>/', $target, $matches)) {
            $target = strtolower(trim($matches[1]));
        }

        foreach ($mailboxes as $address => $mapping) {
            if (strtolower(trim((string) $address)) !== $target) {
                continue;
            }

            if (is_numeric($mapping)) {
                $id = Department::where('is_active', true)->whereKey((int) $mapping)->value('id');
                if ($id) {
                    return (int) $id;
                }
            }

            $name = is_array($mapping) ? ($mapping['department'] ?? null) : $mapping;
            if (is_string($name) && trim($name) !== '') {
                $id = Department::where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
                    ->value('id');
                if ($id) {
                    return (int) $id;
                }
            }
        }

        return Department::where('is_active', true)->orderBy('id')->value('id');
    }
}
