<?php

namespace App\Http\Controllers;

use App\Models\AiUsageLog;
use App\Models\FeedbackPost;
use App\Models\Ticket;
use App\Models\TicketApproval;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetricsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = (string) config('services.metrics.token');

        if ($token === '') {
            abort(404);
        }

        $provided = (string) ($request->bearerToken() ?: $request->query('token', ''));

        if ($provided === '' || ! hash_equals($token, $provided)) {
            abort(403);
        }

        $out = '';

        $out .= "# HELP helpdesk_tickets_by_status Tickets grouped by status\n# TYPE helpdesk_tickets_by_status gauge\n";
        $byStatus = Ticket::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        foreach ($byStatus as $status => $count) {
            $statusLabel = $status instanceof \BackedEnum ? $status->value : (string) $status;
            $out .= 'helpdesk_tickets_by_status{status="'.addslashes($statusLabel).'"} '.(int) $count."\n";
        }

        $openStatuses = ['open', 'in_progress', 'waiting', 'answered'];
        $openCount = Ticket::whereIn('status', $openStatuses)->count();
        $unassignedOpen = Ticket::whereIn('status', $openStatuses)->whereNull('assigned_to')->count();
        $slaBreached = Ticket::where('sla_breached', true)->count();
        $snoozed = Ticket::whereNotNull('snoozed_until')->where('snoozed_until', '>', now())->count();
        $pendingApprovals = TicketApproval::where('status', 'pending')->count();
        $feedbackPosts = FeedbackPost::count();

        $out .= "# HELP helpdesk_tickets_open Tickets in open/in_progress/waiting/answered\n# TYPE helpdesk_tickets_open gauge\nhelpdesk_tickets_open {$openCount}\n";
        $out .= "# HELP helpdesk_tickets_unassigned_open Open tickets without assignee\n# TYPE helpdesk_tickets_unassigned_open gauge\nhelpdesk_tickets_unassigned_open {$unassignedOpen}\n";
        $out .= "# HELP helpdesk_tickets_sla_breached Tickets flagged as SLA breached\n# TYPE helpdesk_tickets_sla_breached gauge\nhelpdesk_tickets_sla_breached {$slaBreached}\n";
        $out .= "# HELP helpdesk_tickets_snoozed Tickets currently snoozed\n# TYPE helpdesk_tickets_snoozed gauge\nhelpdesk_tickets_snoozed {$snoozed}\n";
        $out .= "# HELP helpdesk_ticket_approvals_pending Pending ticket approvals\n# TYPE helpdesk_ticket_approvals_pending gauge\nhelpdesk_ticket_approvals_pending {$pendingApprovals}\n";
        $out .= "# HELP helpdesk_feedback_posts Total feedback board posts\n# TYPE helpdesk_feedback_posts gauge\nhelpdesk_feedback_posts {$feedbackPosts}\n";

        $queuePending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $queueFailed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $out .= "# HELP helpdesk_queue_pending Pending queued jobs\n# TYPE helpdesk_queue_pending gauge\nhelpdesk_queue_pending {$queuePending}\n";
        $out .= "# HELP helpdesk_queue_failed Failed queued jobs\n# TYPE helpdesk_queue_failed gauge\nhelpdesk_queue_failed {$queueFailed}\n";

        $aiCalls = AiUsageLog::whereDate('created_at', today())->count();
        $aiCost = (float) AiUsageLog::whereDate('created_at', today())->sum('cost_estimated');
        $out .= "# HELP helpdesk_ai_calls_today AI calls today\n# TYPE helpdesk_ai_calls_today gauge\nhelpdesk_ai_calls_today {$aiCalls}\n";
        $out .= "# HELP helpdesk_ai_cost_today_usd Estimated AI cost today (USD)\n# TYPE helpdesk_ai_cost_today_usd gauge\nhelpdesk_ai_cost_today_usd ".number_format($aiCost, 6, '.', '')."\n";

        $csat = (float) Ticket::whereNotNull('satisfaction_rating')->avg('satisfaction_rating');
        $out .= "# HELP helpdesk_csat_avg Average satisfaction rating\n# TYPE helpdesk_csat_avg gauge\nhelpdesk_csat_avg ".number_format($csat, 3, '.', '')."\n";

        return response($out, 200)->header('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
    }
}
