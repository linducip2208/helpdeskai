<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\User;

class ApprovalService
{
    public function __construct(
        protected TicketService $tickets,
        protected AppNotificationService $notifier,
    ) {}

    public function request(Ticket $ticket, User $requester, string $reason): TicketApproval
    {
        abort_if(in_array($ticket->status->value ?? $ticket->status, ['closed', 'resolved'], true), 422, 'Cannot request approval on a resolved or closed ticket.');

        abort_if(
            $ticket->approvals()->where('status', 'pending')->exists(),
            422,
            'A pending approval request already exists for this ticket.'
        );

        $approval = $ticket->approvals()->create([
            'requested_by' => $requester->id,
            'status' => 'pending',
            'reason' => $reason,
        ]);

        ActivityLogService::log(
            'ticket_approval_requested',
            $ticket,
            $ticket->subject,
            ['approval_id' => $approval->id, 'by' => $requester->id]
        );

        $approvers = User::permission('tickets.approve')->where('is_active', true)->get();
        $this->notifier->notifyMany(
            $approvers,
            'ticket.approval_requested',
            "Approval requested: {$ticket->uid}",
            $reason,
            route('admin.tickets.show', $ticket),
            ['ticket_id' => $ticket->id, 'approval_id' => $approval->id]
        );

        return $approval;
    }

    public function decide(TicketApproval $approval, User $reviewer, bool $approve, ?string $note = null): TicketApproval
    {
        abort_unless($reviewer->can('tickets.approve'), 403, 'You are not allowed to decide approvals.');
        abort_if($approval->status !== 'pending', 422, 'This approval has already been decided.');
        abort_if($approval->requested_by === $reviewer->id, 403, 'You cannot decide your own approval request.');

        $approval->update([
            'status' => $approve ? 'approved' : 'rejected',
            'reviewer_id' => $reviewer->id,
            'decision_note' => $note,
            'decided_at' => now(),
        ]);

        $ticket = $approval->ticket;

        ActivityLogService::log(
            $approve ? 'ticket_approval_approved' : 'ticket_approval_rejected',
            $ticket,
            $ticket->subject,
            ['approval_id' => $approval->id, 'by' => $reviewer->id]
        );

        $noteLine = trim(($approve ? '[Approval approved]' : '[Approval rejected]').' '.($note ?? ''));
        $this->tickets->addReply($ticket, $reviewer->id, $noteLine, true);

        if ($requester = User::find($approval->requested_by)) {
            $this->notifier->notify(
                $requester,
                $approve ? 'ticket.approval_approved' : 'ticket.approval_rejected',
                ($approve ? 'Approval approved' : 'Approval rejected').": {$ticket->uid}",
                $note ?: $ticket->subject,
                route('admin.tickets.show', $ticket),
                ['ticket_id' => $ticket->id, 'approval_id' => $approval->id]
            );
        }

        return $approval->fresh();
    }
}
