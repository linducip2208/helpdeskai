@php
    $trendValues = array_values(array_map('intval', ($ticketTrends ?? [])['values'] ?? []));
    $trendLabels = array_values(($ticketTrends ?? [])['labels'] ?? []);
    $trendTotal = array_sum($trendValues);
    $trendPeak = max($trendValues ?: [0]);
    $trendMaximum = max(1, $trendPeak);
    $chartWidth = 720;
    $plotLeft = 34;
    $plotRight = 706;
    $plotTop = 18;
    $plotBottom = 178;
    $pointCount = count($trendValues);
    $chartPoints = [];

    foreach ($trendValues as $index => $value) {
        $x = $pointCount > 1
            ? $plotLeft + (($plotRight - $plotLeft) * $index / ($pointCount - 1))
            : ($plotLeft + $plotRight) / 2;
        $y = $plotBottom - (($value / $trendMaximum) * ($plotBottom - $plotTop));
        $chartPoints[] = [
            'x' => round($x, 2),
            'y' => round($y, 2),
            'value' => $value,
            'label' => $trendLabels[$index] ?? '',
        ];
    }

    $trendPath = '';
    foreach ($chartPoints as $index => $point) {
        $trendPath .= ($index === 0 ? 'M ' : ' L ').$point['x'].' '.$point['y'];
    }

    $firstPoint = $chartPoints[0] ?? ['x' => $plotLeft, 'y' => $plotBottom];
    $lastPoint = $chartPoints[array_key_last($chartPoints)] ?? ['x' => $plotRight, 'y' => $plotBottom];
    $trendAreaPath = $trendPath.' L '.$lastPoint['x'].' '.$plotBottom.' L '.$firstPoint['x'].' '.$plotBottom.' Z';
    $labelInterval = max(1, (int) ceil(max(1, $pointCount) / 5));

    $statusToneMap = [
        'open' => 'blue',
        'in_progress' => 'indigo',
        'waiting' => 'amber',
        'answered' => 'cyan',
        'resolved' => 'green',
        'closed' => 'slate',
    ];
    $priorityToneMap = [
        'urgent' => 'red',
        'high' => 'amber',
        'medium' => 'blue',
        'low' => 'slate',
    ];
    $statusData = $byStatus ?? [];
    arsort($statusData);
    $statusTotal = array_sum(array_map('intval', $statusData));
    $statusRows = [];

    foreach ($statusData as $status => $count) {
        $statusKey = (string) $status;
        $statusCount = (int) $count;
        $statusRows[] = [
            'label' => __(ucwords(str_replace('_', ' ', $statusKey))),
            'count' => $statusCount,
            'percent' => $statusTotal > 0 ? (int) round(($statusCount / $statusTotal) * 100) : 0,
            'tone' => $statusToneMap[$statusKey] ?? 'slate',
        ];
    }

    $priorityData = $byPriority ?? [];
    $priorityTotal = array_sum(array_map('intval', $priorityData));
    $priorityRows = [];

    foreach (['urgent', 'high', 'medium', 'low'] as $priority) {
        if (! array_key_exists($priority, $priorityData)) {
            continue;
        }

        $priorityCount = (int) $priorityData[$priority];
        $priorityRows[] = [
            'label' => __(ucfirst($priority)),
            'count' => $priorityCount,
            'percent' => $priorityTotal > 0 ? (int) round(($priorityCount / $priorityTotal) * 100) : 0,
            'tone' => $priorityToneMap[$priority],
        ];
    }

    $workloadMax = max(1, (int) collect($agentWorkload ?? [])->max('total'));
    $csatValue = is_numeric($csatAvg ?? null) && (float) $csatAvg > 0
        ? number_format((float) $csatAvg, 1)
        : '—';
    $aiCostValue = number_format((float) ($aiCostMonth ?? 0), 4, '.', ',');
@endphp

<div class="admin-dashboard">
    <section class="dashboard-welcome" aria-labelledby="dashboard-welcome-title">
        <div class="dashboard-welcome-copy">
            <div class="dashboard-eyebrow">
                <span class="dashboard-live-mark" aria-hidden="true"></span>
                {{ __('Team support snapshot') }}
            </div>
            <h1 id="dashboard-welcome-title">{{ __('Hello, :name', ['name' => auth()->user()?->name ?? __('there')]) }}</h1>
            <p>{{ __('Stay ahead of incoming demand, service levels, and team activity.') }}</p>
        </div>
        <div class="dashboard-welcome-count">
            <span>{{ __('Opened today') }}</span>
            <strong>{{ number_format($ticketsToday ?? 0) }}</strong>
            <small>{{ __('new tickets') }}</small>
        </div>
    </section>

    <section class="dashboard-metric-grid" aria-label="{{ __('Key support metrics') }}">
        <article class="dashboard-metric dashboard-metric--blue">
            <div class="dashboard-metric-top">
                <span class="dashboard-metric-label">{{ __('Tickets in last 30 days') }}</span>
                <span class="dashboard-metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M7 3.5h7l4 4v13H6V4.5a1 1 0 0 1 1-1z"/><path d="M14 3.5v5h5M9 13h6M9 17h4"/></svg>
                </span>
            </div>
            <strong class="dashboard-metric-value">{{ number_format($totalTickets ?? 0) }}</strong>
            <div class="dashboard-metric-foot">
                <span>{{ __(':today today', ['today' => number_format($ticketsToday ?? 0)]) }}</span>
                <span class="dashboard-foot-separator" aria-hidden="true"></span>
                <span>{{ __(':week this week', ['week' => number_format($ticketsThisWeek ?? 0)]) }}</span>
            </div>
        </article>

        <article class="dashboard-metric dashboard-metric--amber">
            <div class="dashboard-metric-top">
                <span class="dashboard-metric-label">{{ __('Open tickets') }}</span>
                <span class="dashboard-metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
            <strong class="dashboard-metric-value">{{ number_format($openTickets ?? 0) }}</strong>
            <div class="dashboard-metric-foot">
                <span>{{ __(':pending pending', ['pending' => number_format($pendingTickets ?? 0)]) }}</span>
                <span class="dashboard-foot-separator" aria-hidden="true"></span>
                <span>{{ __(':unassigned unassigned', ['unassigned' => number_format($unassignedTickets ?? 0)]) }}</span>
            </div>
        </article>

        <article class="dashboard-metric dashboard-metric--cyan">
            <div class="dashboard-metric-top">
                <span class="dashboard-metric-label">{{ __('Avg first response') }}</span>
                <span class="dashboard-metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l2.5 1.5M7 3.5l-2 2M17 3.5l2 2"/></svg>
                </span>
            </div>
            <strong class="dashboard-metric-value dashboard-metric-value--text">{{ $avgResponse ?? '—' }}</strong>
            <div class="dashboard-metric-foot">
                <span>{{ __('Avg resolution') }}</span>
                <strong>{{ $avgResolution ?? '—' }}</strong>
            </div>
        </article>

        <article class="dashboard-metric dashboard-metric--green">
            <div class="dashboard-metric-top">
                <span class="dashboard-metric-label">{{ __('SLA compliance') }}</span>
                <span class="dashboard-metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 7 2.7v5.1c0 4.7-2.8 8.3-7 10.2-4.2-1.9-7-5.5-7-10.2V5.7L12 3z"/><path d="m8.5 11.8 2.2 2.2 4.8-4.8"/></svg>
                </span>
            </div>
            <strong class="dashboard-metric-value">{{ $slaCompliance ?? '—' }}</strong>
            <div class="dashboard-metric-foot">
                <span>{{ __(':count breached', ['count' => number_format($slaBreached ?? 0)]) }}</span>
                <span class="dashboard-foot-separator" aria-hidden="true"></span>
                <span>{{ __('Last 30 days') }}</span>
            </div>
        </article>
    </section>

    <div class="dashboard-overview-grid">
        <section class="dashboard-panel dashboard-trend-panel" aria-labelledby="dashboard-trend-title">
            <header class="dashboard-panel-header dashboard-trend-header">
                <div>
                    <span class="dashboard-section-kicker">{{ __('Ticket volume') }}</span>
                    <h2 id="dashboard-trend-title">{{ __('Ticket Trends') }}</h2>
                    <p>{{ __('Daily intake over the past two weeks') }}</p>
                </div>
                <span class="dashboard-period-label">{{ __('Last 14 days') }}</span>
            </header>

            <div class="dashboard-chart-summary">
                <div>
                    <strong>{{ number_format($trendTotal) }}</strong>
                    <span>{{ __('tickets in period') }}</span>
                </div>
                <div class="dashboard-chart-peak">
                    <span>{{ __('Daily peak') }}</span>
                    <strong>{{ number_format($trendPeak) }}</strong>
                </div>
            </div>

            @if($trendTotal > 0)
                <div class="dashboard-trend-chart-wrap">
                    <svg class="dashboard-trend-chart" viewBox="0 0 {{ $chartWidth }} 230" role="img" aria-labelledby="dashboard-trend-chart-title dashboard-trend-chart-description">
                        <title id="dashboard-trend-chart-title">{{ __('New tickets over the last 14 days') }}</title>
                        <desc id="dashboard-trend-chart-description">{{ __('A daily ticket volume line chart. The highest daily value is :count.', ['count' => $trendPeak]) }}</desc>
                        <defs>
                            <linearGradient id="dashboard-trend-fill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="var(--tblr-primary)" stop-opacity=".2"/>
                                <stop offset="100%" stop-color="var(--tblr-primary)" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        @foreach(range(0, 3) as $gridStep)
                            @php
                                $gridY = $plotTop + (($plotBottom - $plotTop) * $gridStep / 3);
                                $gridValue = (int) round($trendMaximum * (3 - $gridStep) / 3);
                            @endphp
                            <line class="dashboard-chart-gridline" x1="{{ $plotLeft }}" y1="{{ $gridY }}" x2="{{ $plotRight }}" y2="{{ $gridY }}"/>
                            <text class="dashboard-chart-axis-label" x="22" y="{{ $gridY + 4 }}" text-anchor="end">{{ $gridValue }}</text>
                        @endforeach
                        <path class="dashboard-trend-area" d="{{ $trendAreaPath }}"/>
                        <path class="dashboard-trend-line" d="{{ $trendPath }}"/>
                        @foreach($chartPoints as $index => $point)
                            <circle
                                class="dashboard-trend-point {{ $index === $pointCount - 1 ? 'is-current' : '' }}"
                                cx="{{ $point['x'] }}"
                                cy="{{ $point['y'] }}"
                                r="{{ $index === $pointCount - 1 ? 4 : 2.5 }}"
                            />
                            @if($index % $labelInterval === 0 || $index === $pointCount - 1)
                                <text class="dashboard-chart-axis-label dashboard-chart-date-label" x="{{ $point['x'] }}" y="211" text-anchor="middle">{{ $point['label'] }}</text>
                            @endif
                        @endforeach
                    </svg>
                </div>
            @else
                <div class="dashboard-chart-empty">
                    <span class="dashboard-empty-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 18V6M4 18h16M8 14l3-3 3 2 5-6"/></svg>
                    </span>
                    <strong>{{ __('No ticket activity yet') }}</strong>
                    <span>{{ __('New tickets will appear here as they come in.') }}</span>
                </div>
            @endif
        </section>

        <section class="dashboard-panel dashboard-breakdown-panel" aria-labelledby="dashboard-breakdown-title">
            <header class="dashboard-panel-header">
                <div>
                    <span class="dashboard-section-kicker">{{ __('Last 30 days') }}</span>
                    <h2 id="dashboard-breakdown-title">{{ __('Ticket distribution') }}</h2>
                </div>
                <span class="dashboard-distribution-total">{{ number_format($statusTotal) }} <small>{{ __('tickets') }}</small></span>
            </header>

            <div class="dashboard-distribution-group">
                <div class="dashboard-subsection-heading">
                    <h3>{{ __('By status') }}</h3>
                    <span>{{ __(':count total', ['count' => number_format($statusTotal)]) }}</span>
                </div>
                @forelse($statusRows as $row)
                    <div class="dashboard-distribution-row">
                        <div class="dashboard-distribution-label">
                            <span class="dashboard-tone-dot dashboard-tone-dot--{{ $row['tone'] }}" aria-hidden="true"></span>
                            <span>{{ $row['label'] }}</span>
                            <strong>{{ number_format($row['count']) }}</strong>
                            <small>{{ $row['percent'] }}%</small>
                        </div>
                        <div class="dashboard-meter" role="progressbar" aria-label="{{ $row['label'] }}" aria-valuenow="{{ $row['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                            <span class="dashboard-meter-fill dashboard-meter-fill--{{ $row['tone'] }}" style="width: {{ $row['percent'] }}%"></span>
                        </div>
                    </div>
                @empty
                    <p class="dashboard-inline-empty">{{ __('No ticket status data for this period.') }}</p>
                @endforelse
            </div>

            <div class="dashboard-distribution-group dashboard-priority-group">
                <div class="dashboard-subsection-heading">
                    <h3>{{ __('By priority') }}</h3>
                    <span>{{ __(':count total', ['count' => number_format($priorityTotal)]) }}</span>
                </div>
                @forelse($priorityRows as $row)
                    <div class="dashboard-priority-row">
                        <span class="dashboard-tone-dot dashboard-tone-dot--{{ $row['tone'] }}" aria-hidden="true"></span>
                        <span>{{ $row['label'] }}</span>
                        <div class="dashboard-priority-meter" aria-hidden="true">
                            <span class="dashboard-meter-fill dashboard-meter-fill--{{ $row['tone'] }}" style="width: {{ $row['percent'] }}%"></span>
                        </div>
                        <strong>{{ number_format($row['count']) }}</strong>
                    </div>
                @empty
                    <p class="dashboard-inline-empty">{{ __('No priority data for this period.') }}</p>
                @endforelse
            </div>

            <div class="dashboard-service-pulse" aria-label="{{ __('Service outcomes') }}">
                <div>
                    <span>{{ __('CSAT average') }}</span>
                    <strong>{{ $csatValue }}<small>/5</small></strong>
                </div>
                <div>
                    <span>{{ __('Resolved') }}</span>
                    <strong>{{ number_format($resolvedTickets ?? 0) }}</strong>
                </div>
                <div>
                    <span>{{ __('Closed') }}</span>
                    <strong>{{ number_format($closedTickets ?? 0) }}</strong>
                </div>
                <div>
                    <span>{{ __('AI cost this month') }}</span>
                    <strong>{{ $aiCostValue }}</strong>
                </div>
            </div>
        </section>
    </div>

    <div class="dashboard-operations-grid">
        <section class="dashboard-panel dashboard-tickets-panel" aria-labelledby="dashboard-recent-tickets-title">
            <header class="dashboard-panel-header">
                <div>
                    <span class="dashboard-section-kicker">{{ __('Latest activity') }}</span>
                    <h2 id="dashboard-recent-tickets-title">{{ __('Recent tickets') }}</h2>
                </div>
                @can('tickets.view')
                    <a href="{{ route('admin.tickets.index') }}" class="dashboard-text-link">
                        {{ __('View all') }}
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endcan
            </header>
            <div class="dashboard-ticket-table-wrap">
                <table class="dashboard-ticket-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Ticket') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                            <th scope="col">{{ __('Priority') }}</th>
                            <th scope="col">{{ __('Created') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTickets ?? [] as $ticket)
                            @php
                                $ticketStatus = (string) ($ticket->status?->value ?? $ticket->status);
                                $ticketPriority = strtolower((string) ($ticket->priority ?? 'medium'));
                                $statusTone = $statusToneMap[$ticketStatus] ?? 'slate';
                                $priorityTone = $priorityToneMap[$ticketPriority] ?? 'slate';
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="dashboard-ticket-subject">{{ $ticket->subject }}</a>
                                    <span class="dashboard-ticket-meta">{{ $ticket->uid }} <span aria-hidden="true">·</span> {{ $ticket->user?->name ?? __('Customer') }}</span>
                                </td>
                                <td><span class="dashboard-state dashboard-state--{{ $statusTone }}">{{ __(ucwords(str_replace('_', ' ', $ticketStatus))) }}</span></td>
                                <td><span class="dashboard-priority dashboard-priority--{{ $priorityTone }}">{{ __(ucfirst($ticketPriority)) }}</span></td>
                                <td class="dashboard-ticket-date">{{ wib($ticket->created_at, 'd M', false) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="dashboard-table-empty">
                                        <strong>{{ __('No tickets yet') }}</strong>
                                        <span>{{ __('New customer requests will be listed here.') }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="dashboard-operations-aside">
            <section class="dashboard-panel dashboard-workload-panel" aria-labelledby="dashboard-workload-title">
                <header class="dashboard-panel-header">
                    <div>
                        <span class="dashboard-section-kicker">{{ __('Active queue') }}</span>
                        <h2 id="dashboard-workload-title">{{ __('Agent workload') }}</h2>
                    </div>
                    @can('manage_users')
                        <a href="{{ route('admin.users.index') }}" class="dashboard-icon-link" aria-label="{{ __('View all agents') }}">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    @endcan
                </header>
                <div class="dashboard-workload-list">
                    @forelse($agentWorkload ?? [] as $row)
                        @php
                            $agentName = $row->assignedTo?->name ?? __('Unassigned');
                            $workloadPercent = min(100, (int) round(((int) $row->total / $workloadMax) * 100));
                        @endphp
                        <div class="dashboard-workload-row">
                            <span class="dashboard-agent-avatar" aria-hidden="true">{{ strtoupper(mb_substr($agentName, 0, 1)) }}</span>
                            <div class="dashboard-workload-info">
                                <div class="dashboard-workload-caption">
                                    <strong>{{ $agentName }}</strong>
                                    <span>{{ number_format($row->total) }} {{ __('tickets') }}</span>
                                </div>
                                <div class="dashboard-workload-meter" role="progressbar" aria-label="{{ __('Workload for :name', ['name' => $agentName]) }}" aria-valuenow="{{ $workloadPercent }}" aria-valuemin="0" aria-valuemax="100">
                                    <span style="width: {{ $workloadPercent }}%"></span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="dashboard-empty-compact">
                            <strong>{{ __('No active assignments') }}</strong>
                            <span>{{ __('Assigned open tickets will appear here.') }}</span>
                        </div>
                    @endforelse
                </div>
            </section>

            <div class="dashboard-sla-grid">
                <section class="dashboard-panel dashboard-sla-panel dashboard-sla-panel--risk" aria-labelledby="dashboard-sla-risk-title">
                    <header class="dashboard-panel-header">
                        <div>
                            <span class="dashboard-section-kicker">{{ __('Needs attention') }}</span>
                            <h2 id="dashboard-sla-risk-title">{{ __('SLA At Risk') }}</h2>
                        </div>
                        <span class="dashboard-sla-count dashboard-sla-count--risk">{{ number_format(($slaAtRisk ?? collect())->count()) }}</span>
                    </header>
                    <div class="dashboard-sla-list">
                        @forelse($slaAtRisk ?? [] as $ticket)
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="dashboard-sla-item">
                                <span class="dashboard-sla-copy">
                                    <strong>{{ $ticket->uid }}</strong>
                                    <span>{{ $ticket->subject }}</span>
                                    <small>{{ __('Due') }} {{ wib($ticket->sla_due_at, 'd M, H:i', false) }}</small>
                                </span>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @empty
                            <p class="dashboard-sla-empty">{{ __('No tickets at risk.') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="dashboard-panel dashboard-sla-panel dashboard-sla-panel--breached" aria-labelledby="dashboard-sla-breached-title">
                    <header class="dashboard-panel-header">
                        <div>
                            <span class="dashboard-section-kicker">{{ __('Past deadline') }}</span>
                            <h2 id="dashboard-sla-breached-title">{{ __('SLA Breached') }}</h2>
                        </div>
                        <span class="dashboard-sla-count dashboard-sla-count--breached">{{ number_format(($slaBreachedTop ?? collect())->count()) }}</span>
                    </header>
                    <div class="dashboard-sla-list">
                        @forelse($slaBreachedTop ?? [] as $ticket)
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="dashboard-sla-item">
                                <span class="dashboard-sla-copy">
                                    <strong>{{ $ticket->uid }}</strong>
                                    <span>{{ $ticket->subject }}</span>
                                    <small>{{ __('Due') }} {{ wib($ticket->sla_due_at, 'd M, H:i', false) }}</small>
                                </span>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @empty
                            <p class="dashboard-sla-empty">{{ __('No breached tickets.') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>

            @can('manage_users')
                <section class="dashboard-panel dashboard-users-panel" aria-labelledby="dashboard-recent-users-title">
                    <header class="dashboard-panel-header">
                        <div>
                            <span class="dashboard-section-kicker">{{ __('Customer directory') }}</span>
                            <h2 id="dashboard-recent-users-title">{{ __('Recent users') }}</h2>
                        </div>
                        <a href="{{ route('admin.users.index') }}" class="dashboard-text-link">
                            {{ __('View all') }}
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </header>
                    <div class="dashboard-user-list">
                        @forelse($recentUsers ?? [] as $user)
                            <a href="{{ route('admin.users.show', $user) }}" class="dashboard-user-row">
                                <span class="dashboard-user-avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <span class="dashboard-user-details">
                                    <strong>{{ $user->name }}</strong>
                                    <small>{{ $user->email }}</small>
                                </span>
                                <span class="dashboard-user-date">{{ wib($user->created_at, 'd M', false) }}</span>
                            </a>
                        @empty
                            <div class="dashboard-empty-compact">
                                <strong>{{ __('No users yet') }}</strong>
                                <span>{{ __('New accounts will appear here.') }}</span>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endcan
        </div>
    </div>
</div>
