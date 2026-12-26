<x-app-layout>
    <x-slot name="header">
        <div class="customer-page-heading">
            <div>
                <p class="customer-page-kicker">{{ __('Support Inbox') }}</p>
                <h2 class="page-title mb-0">{{ __('Dashboard') }}</h2>
            </div>
            <a href="{{ route('user.tickets.create') }}" class="btn btn-primary">{{ __('New Ticket') }}</a>
        </div>
    </x-slot>

    <div class="row row-cards customer-metrics mb-3">
        <div class="col-12 col-md-4">
            <div class="card dashboard-metric">
                <div class="card-body">
                    <div class="dashboard-metric-head">
                        <div class="dashboard-metric-label">{{ __('Open Tickets') }}</div>
                        <span class="dashboard-metric-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                    </div>
                    <div class="dashboard-metric-value">{{ $stats['open_tickets'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card dashboard-metric">
                <div class="card-body">
                    <div class="dashboard-metric-head">
                        <div class="dashboard-metric-label">{{ __('Total Tickets') }}</div>
                        <span class="dashboard-metric-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2h1z"/><path d="M14 3v5h5M8 13h8M8 17h6"/></svg>
                        </span>
                    </div>
                    <div class="dashboard-metric-value">{{ $stats['total_tickets'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card dashboard-metric">
                <div class="card-body">
                    <div class="dashboard-metric-head">
                        <div class="dashboard-metric-label">{{ __('Resolved') }}</div>
                        <span class="dashboard-metric-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
                        </span>
                    </div>
                    <div class="dashboard-metric-value">{{ $stats['resolved_tickets'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card customer-ticket-panel">
        <div class="card-header">
            <h3 class="card-title">{{ __('Recent Tickets') }}</h3>
        </div>
        <div class="card-body">
            @if(isset($recentTickets) && count($recentTickets) > 0)
                @foreach($recentTickets as $ticket)
                    @php
                        $st = (string) ($ticket->status?->value ?? $ticket->status);
                        $statusClass = match($st) {
                            'open', 'resolved', 'answered' => 'bg-green-lt',
                            'pending', 'waiting' => 'bg-yellow-lt',
                            'in_progress' => 'bg-blue-lt',
                            default => 'bg-secondary-lt',
                        };
                    @endphp
                    <a href="{{ route('user.tickets.show', $ticket) }}" class="customer-ticket-row">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="customer-ticket-subject">{{ $ticket->subject }}</span>
                            <span class="badge {{ $statusClass }}">
                                {{ ucfirst(str_replace('_', ' ', $st)) }}
                            </span>
                        </div>
                        <span class="customer-ticket-date">{{ $ticket->created_at->diffForHumans() }}</span>
                    </a>
                @endforeach
            @else
                <div class="empty">
                    <p class="empty-title">No tickets yet</p>
                    <p class="empty-subtitle">Create your first ticket to get started.</p>
                    <div class="empty-action">
                        <a href="{{ route('user.tickets.create') }}" class="btn btn-primary">Create your first ticket</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
