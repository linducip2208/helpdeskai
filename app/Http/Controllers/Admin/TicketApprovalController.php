<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketApprovalController extends Controller
{
    public function __construct(protected ApprovalService $approvals) {}

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->approvals->request($ticket, $request->user(), $validated['reason']);

        return back()->with('success', 'Approval requested.');
    }

    public function decide(Request $request, Ticket $ticket, TicketApproval $approval): RedirectResponse
    {
        abort_unless($approval->ticket_id === $ticket->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->approvals->decide(
            $approval,
            $request->user(),
            $validated['decision'] === 'approved',
            $validated['note'] ?? null
        );

        return back()->with('success', 'Approval '.$validated['decision'].'.');
    }
}
