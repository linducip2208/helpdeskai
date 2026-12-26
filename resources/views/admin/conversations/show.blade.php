@extends('layouts.admin')
@section('title', 'Conversation #' . $conversation->id)
@section('content')
<div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
        <a href="{{ route('admin.conversations.index') }}">&larr; Back to Conversations</a>
        <h2 class="page-title mt-1">Conversation with {{ $conversation->user->name ?? 'Guest' }}</h2>
        <p class="text-muted small mb-0">{{ $conversation->subject ?? 'Chat' }} &middot; {{ ucfirst($conversation->status) }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($conversation->converted_ticket_id)
            <a href="{{ route('admin.tickets.show', $conversation->converted_ticket_id) }}" class="btn btn-success-lt">View ticket {{ $conversation->convertedTicket?->uid }}</a>
        @else
            <form action="{{ route('admin.conversations.convert', $conversation) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary">Convert to ticket</button>
            </form>
        @endif
        <form action="{{ route('admin.conversations.destroy', $conversation) }}" method="POST" onsubmit="return confirm('Delete this conversation?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger-lt">Delete</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body" id="messages-container" style="height: calc(100vh - 350px); min-height: 400px; overflow-y: auto;">
        @forelse($messages ?? [] as $message)
            @if($message->sender_type === 'system')
                <div class="text-center text-muted small my-2">{{ $message->body }}</div>
            @else
                @php $isStaff = in_array($message->sender_type, ['agent', 'ai'], true); @endphp
                <div class="d-flex {{ $isStaff ? 'justify-content-end' : 'justify-content-start' }} mb-2">
                    <div class="card {{ $isStaff ? 'bg-primary-lt' : '' }} mb-0" style="max-width: 75%;">
                        <div class="card-body py-2 px-3">
                            <div class="small fw-bold mb-1">
                                {{ $message->sender_type === 'ai' ? 'AI Assistant' : ($isStaff ? ($message->user->name ?? 'Agent') : ($message->user->name ?? 'Customer')) }}
                            </div>
                            @if($message->type === 'file')
                                <a href="{{ route('admin.conversations.attachment', [$conversation, $message]) }}" class="small">{{ $message->metadata['file_name'] ?? $message->body }}</a>
                            @else
                                <div class="small" style="white-space: pre-line;">{{ $message->body }}</div>
                            @endif
                            <div class="text-muted small mt-1">{{ $message->created_at->format('H:i') }}</div>
                        </div>
                    </div>
                </div>
            @endif
        @empty
            <div class="empty">
                <p class="empty-title">No messages yet</p>
                <p class="empty-subtitle text-muted">Send the first message below.</p>
            </div>
        @endforelse
    </div>
    <div class="px-3 pt-2 text-muted small d-none" id="typing-indicator"></div>
    <div class="card-footer">
        <form action="{{ route('admin.conversations.reply', $conversation) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-2">
                <div class="col">
                    <input type="text" name="body" id="chat-body" placeholder="Type your message..." class="form-control" autocomplete="off">
                </div>
                <div class="col-auto">
                    <input type="file" name="attachment" id="chat-attachment" class="form-control" style="max-width: 12rem;">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Send</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const conversationId = {{ $conversation->id }};
    const me = @json(auth()->user()->name);
    const container = document.getElementById('messages-container');
    const typing = document.getElementById('typing-indicator');
    const input = document.getElementById('chat-body');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    if (container) container.scrollTop = container.scrollHeight;

    function appendMessage(msg) {
        if (!container || !msg) return;
        if (msg.sender_type === 'system') {
            const sys = document.createElement('div');
            sys.className = 'text-center text-muted small my-2';
            sys.textContent = msg.body;
            container.appendChild(sys);
        } else {
            const isStaff = ['agent', 'ai'].includes(msg.sender_type);
            const row = document.createElement('div');
            row.className = 'd-flex ' + (isStaff ? 'justify-content-end' : 'justify-content-start') + ' mb-2';
            const card = document.createElement('div');
            card.className = 'card mb-0 ' + (isStaff ? 'bg-primary-lt' : '');
            card.style.maxWidth = '75%';
            const body = document.createElement('div');
            body.className = 'card-body py-2 px-3';
            const who = document.createElement('div');
            who.className = 'small fw-bold mb-1';
            who.textContent = msg.sender_type === 'ai' ? 'AI Assistant' : (isStaff ? (msg.user_name || 'Agent') : (msg.user_name || 'Customer'));
            const text = document.createElement('div');
            text.className = 'small';
            text.style.whiteSpace = 'pre-line';
            text.textContent = (msg.type === 'file' ? '📎 ' : '') + (msg.file_name || msg.body);
            const time = document.createElement('div');
            time.className = 'text-muted small mt-1';
            time.textContent = msg.created_at || '';
            body.append(who, text, time);
            card.appendChild(body);
            row.appendChild(card);
            container.appendChild(row);
        }
        container.scrollTop = container.scrollHeight;
    }

    if (window.Echo) {
        window.Echo.private('conversation.' + conversationId)
            .listen('.conversation.message', (payload) => {
                appendMessage(payload.message);
                typing?.classList.add('d-none');
            })
            .listen('.conversation.typing', (payload) => {
                if (!typing || payload.name === me) return;
                typing.textContent = (payload.name || 'Customer') + ' is typing...';
                typing.classList.remove('d-none');
                clearTimeout(typing._timer);
                typing._timer = setTimeout(() => typing.classList.add('d-none'), 3000);
            });
    }

    if (input) {
        let last = 0;
        input.addEventListener('input', () => {
            const now = Date.now();
            if (now - last < 2000) return;
            last = now;
            fetch('{{ route('admin.conversations.typing', $conversation) }}', {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            }).catch(() => {});
        });
    }
})();
</script>
@endsection
