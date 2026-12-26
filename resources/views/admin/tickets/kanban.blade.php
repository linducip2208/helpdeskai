@extends('layouts.admin')
@section('title', 'Ticket Kanban')
@section('page-actions')
    <a href="{{ route('admin.tickets.index') }}" class="btn">&larr; List view</a>
@endsection
@section('content')
<div class="d-flex gap-3 overflow-auto pb-2" style="min-height: 60vh;">
    @foreach($columns as $status => $label)
        <div class="flex-shrink-0" style="width: 18rem;" data-status="{{ $status }}">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">{{ $label }}</h3>
                    <div class="card-actions"><span class="badge bg-secondary-lt">{{ $grouped[$status]->count() }}</span></div>
                </div>
                <div class="card-body p-2 kanban-column" data-status="{{ $status }}" style="min-height: 12rem;">
                    @forelse($grouped[$status] as $ticket)
                        <div class="card mb-2 kanban-card" draggable="true" data-id="{{ $ticket->id }}" data-update-url="{{ route('admin.tickets.update-status', $ticket) }}">
                            <div class="card-body p-2">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="fw-bold small d-block text-truncate">{{ $ticket->subject }}</a>
                                <div class="text-muted small">{{ $ticket->uid }} &middot; {{ $ticket->user->name ?? 'Guest' }}</div>
                                <div class="mt-1">
                                    <span class="badge bg-{{ $ticket->priority_color ?? 'secondary' }}-lt">{{ ucfirst($ticket->priority) }}</span>
                                    @if($ticket->assignedTo)
                                        <span class="text-muted small">{{ $ticket->assignedTo->name }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small text-center my-3">{{ __('No tickets') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let dragged = null;

    document.querySelectorAll('.kanban-card').forEach((card) => {
        card.addEventListener('dragstart', () => { dragged = card; card.classList.add('opacity-50'); });
        card.addEventListener('dragend', () => { card.classList.remove('opacity-50'); });
    });

    document.querySelectorAll('.kanban-column').forEach((column) => {
        column.addEventListener('dragover', (e) => e.preventDefault());
        column.addEventListener('drop', async (e) => {
            e.preventDefault();
            if (!dragged) return;
            const status = column.dataset.status;
            const url = dragged.dataset.updateUrl;
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                    body: JSON.stringify({status}),
                });
                if (res.ok) window.location.reload();
            } catch (err) {}
        });
    });
})();
</script>
@endpush
