<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ __('Live Chat') }}</h2>
    </x-slot>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card d-flex flex-column" style="height: calc(100vh - 250px); min-height: 500px;">
                <div class="card-body overflow-auto" id="chat-container">
                    @forelse($messages ?? $conversation->messages ?? [] as $message)
                        @if($message->sender_type === 'system')
                            <div class="text-center text-muted small my-2">{{ $message->body }}</div>
                        @else
                            @php $isCustomer = $message->sender_type === 'customer'; @endphp
                            <div class="d-flex {{ $isCustomer ? 'justify-content-end' : 'justify-content-start' }} mb-2">
                                <div class="rounded-3 px-3 py-2 {{ $isCustomer ? 'bg-primary text-white' : 'bg-secondary-lt' }}" style="max-width: 75%;">
                                    <div class="small fw-bold mb-1">
                                        {{ $message->sender_type === 'ai' ? 'AI Assistant' : ($isCustomer ? __('You') : ($message->user->name ?? 'Support')) }}
                                    </div>
                                    @if($message->type === 'file')
                                        <a href="{{ route('user.conversations.attachment', [$conversation, $message]) }}" class="small {{ $isCustomer ? 'text-white' : '' }}">{{ $message->metadata['file_name'] ?? $message->body }}</a>
                                    @else
                                        <div class="small" style="white-space: pre-line;">{{ $message->body }}</div>
                                    @endif
                                    <div class="small mt-1 {{ $isCustomer ? 'text-white-50' : 'text-secondary' }}">{{ $message->created_at->format('H:i') }}</div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="empty">
                            <p class="empty-title">{{ __('Start a conversation!') }}</p>
                        </div>
                    @endforelse
                </div>
                <div class="px-3 pt-2 text-muted small d-none" id="typing-indicator"></div>

                <div class="card-footer">
                    <form action="{{ route('user.conversations.reply', $conversation) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-2">
                            <div class="col">
                                <input type="text" name="body" id="chat-body" placeholder="{{ __('Type your message...') }}" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-auto">
                                <input type="file" name="attachment" class="form-control" style="max-width: 11rem;">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary">{{ __('Send') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const conversationId = {{ $conversation->id }};
        const me = @json(auth()->user()->name);
        const container = document.getElementById('chat-container');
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
                const isCustomer = msg.sender_type === 'customer';
                const row = document.createElement('div');
                row.className = 'd-flex ' + (isCustomer ? 'justify-content-end' : 'justify-content-start') + ' mb-2';
                const bubble = document.createElement('div');
                bubble.className = 'rounded-3 px-3 py-2 ' + (isCustomer ? 'bg-primary text-white' : 'bg-secondary-lt');
                bubble.style.maxWidth = '75%';
                const who = document.createElement('div');
                who.className = 'small fw-bold mb-1';
                who.textContent = msg.sender_type === 'ai' ? 'AI Assistant' : (isCustomer ? 'You' : (msg.user_name || 'Support'));
                const text = document.createElement('div');
                text.className = 'small';
                text.style.whiteSpace = 'pre-line';
                text.textContent = (msg.type === 'file' ? '📎 ' : '') + (msg.file_name || msg.body);
                const time = document.createElement('div');
                time.className = 'small mt-1 ' + (isCustomer ? 'text-white-50' : 'text-secondary');
                time.textContent = msg.created_at || '';
                bubble.append(who, text, time);
                row.appendChild(bubble);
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
                    typing.textContent = (payload.name || 'Support') + ' is typing...';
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
                fetch('{{ route('user.conversations.typing', $conversation) }}', {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                }).catch(() => {});
            });
        }
    })();
    </script>
</x-app-layout>
