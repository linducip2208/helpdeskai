<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Illuminate\Console\Command;

class WakeSnoozedTickets extends Command
{
    protected $signature = 'tickets:snooze';

    protected $description = 'Notify assignees about snoozed tickets that are due and clear their snooze';

    public function handle(AppNotificationService $notifier): int
    {
        $due = Ticket::whereNotNull('snoozed_until')
            ->where('snoozed_until', '<=', now())
            ->get();

        foreach ($due as $ticket) {
            $ticket->update(['snoozed_until' => null]);

            ActivityLogService::log('ticket_snooze_due', $ticket, $ticket->subject);

            if ($ticket->assigned_to && $assignee = User::find($ticket->assigned_to)) {
                $notifier->notify(
                    $assignee,
                    'ticket.snoozed_due',
                    "Snoozed ticket due: {$ticket->uid}",
                    $ticket->subject,
                    route('admin.tickets.show', $ticket),
                    ['ticket_id' => $ticket->id]
                );
            }
        }

        $this->info("Snoozed tickets due: {$due->count()}.");

        return self::SUCCESS;
    }
}
