<h2>Helpdesk daily digest — {{ $date }}</h2>

<ul>
    <li><strong>New tickets:</strong> {{ $report['total_tickets'] ?? 0 }}</li>
    <li><strong>Resolved:</strong> {{ $report['resolved_tickets'] ?? 0 }}</li>
    <li><strong>Closed:</strong> {{ $report['closed_tickets'] ?? 0 }}</li>
    <li><strong>Open backlog:</strong> {{ $report['open_tickets'] ?? 0 }}</li>
    <li><strong>Unassigned:</strong> {{ $report['unassigned_tickets'] ?? 0 }}</li>
    <li><strong>SLA breached:</strong> {{ $report['sla_breached'] ?? 0 }}</li>
    <li><strong>SLA compliance:</strong> {{ $report['sla_compliance'] !== null ? $report['sla_compliance'].'%' : '-' }}</li>
    <li><strong>Avg first response:</strong> {{ $report['avg_first_response'] ?? '-' }}</li>
    <li><strong>Avg resolution:</strong> {{ $report['avg_resolution'] ?? '-' }}</li>
    <li><strong>CSAT average:</strong> {{ $report['satisfaction_avg'] ?? '-' }}</li>
    <li><strong>Reopened:</strong> {{ $report['reopened_tickets'] ?? 0 }}</li>
    <li><strong>AI calls:</strong> {{ $report['ai_calls'] ?? 0 }} (cost {{ $report['ai_cost'] ?? 0 }})</li>
</ul>

<p><a href="{{ url('/admin') }}">Open dashboard</a></p>
<p>{{ config('app.name') }}</p>
