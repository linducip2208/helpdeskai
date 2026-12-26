<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $ticket->uid }} - {{ $ticket->subject }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin-top: 18px; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
        .meta { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .meta td { padding: 4px 6px; vertical-align: top; }
        .meta td.label { color: #6b7280; width: 130px; }
        .reply { margin-top: 10px; padding: 8px 10px; border: 1px solid #e5e7eb; border-radius: 6px; }
        .reply .head { font-size: 11px; color: #6b7280; margin-bottom: 4px; }
        .internal { background: #fffbeb; border-color: #fde68a; }
        .body { white-space: pre-wrap; }
    </style>
</head>
<body>
    <h1>{{ $ticket->uid }} — {{ $ticket->subject }}</h1>
    <div>Generated {{ now()->format('Y-m-d H:i') }}</div>

    <table class="meta">
        <tr><td class="label">Customer</td><td>{{ $ticket->user->name ?? '-' }} ({{ $ticket->user->email ?? '-' }})</td></tr>
        <tr><td class="label">Status</td><td>{{ ucfirst($ticket->status instanceof \BackedEnum ? $ticket->status->value : $ticket->status) }}</td></tr>
        <tr><td class="label">Priority</td><td>{{ ucfirst($ticket->priority) }}</td></tr>
        <tr><td class="label">Department</td><td>{{ $ticket->department->name ?? '-' }}</td></tr>
        <tr><td class="label">Category</td><td>{{ $ticket->category->name ?? '-' }}</td></tr>
        <tr><td class="label">Assignee</td><td>{{ $ticket->assignedTo->name ?? 'Unassigned' }}</td></tr>
        <tr><td class="label">Created</td><td>{{ $ticket->created_at?->format('Y-m-d H:i') }}</td></tr>
        <tr><td class="label">SLA due</td><td>{{ $ticket->sla_due_at?->format('Y-m-d H:i') ?? '-' }}</td></tr>
    </table>

    <h2>Description</h2>
    <div class="body">{{ $ticket->body }}</div>

    <h2>Conversation</h2>
    @forelse($ticket->replies->sortBy('id') as $reply)
        <div class="reply {{ $reply->is_internal ? 'internal' : '' }}">
            <div class="head">
                {{ $reply->user->name ?? 'User' }}
                @if($reply->is_internal) (internal note) @endif
                &middot; {{ $reply->created_at?->format('Y-m-d H:i') }}
            </div>
            <div class="body">{{ $reply->body }}</div>
        </div>
    @empty
        <p>No replies yet.</p>
    @endforelse

    @if($ticket->attachments->isNotEmpty())
        <h2>Attachments</h2>
        <ul>
            @foreach($ticket->attachments as $attachment)
                <li>{{ $attachment->original_name ?? $attachment->filename }}</li>
            @endforeach
        </ul>
    @endif
</body>
</html>
