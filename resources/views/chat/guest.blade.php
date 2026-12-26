<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ __('Live Chat') }}</h2>
    </x-slot>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card d-flex flex-column" style="height: calc(100vh - 250px); min-height: 500px;">
                <div class="card-body overflow-auto" id="chat-container">
                    @forelse($messages ?? [] as $message)
                        @if($message->sender_type === 'system')
                            <div class="text-center text-muted small my-2">{{ $message->body }}</div>
                        @else
                            @php $isCustomer = $message->sender_type === 'customer'; @endphp
                            <div class="d-flex {{ $isCustomer ? 'justify-content-end' : 'justify-content-start' }} mb-2">
                                <div class="rounded-3 px-3 py-2 {{ $isCustomer ? 'bg-primary text-white' : 'bg-secondary-lt' }}" style="max-width: 75%;">
                                    <div class="small fw-bold mb-1">{{ $message->sender_type === 'ai' ? 'AI Assistant' : ($isCustomer ? __('You') : 'Support') }}</div>
                                    <div class="small" style="white-space: pre-line;">{{ $message->body }}</div>
                                    <div class="small mt-1 {{ $isCustomer ? 'text-white-50' : 'text-secondary' }}">{{ $message->created_at->format('H:i') }}</div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="empty"><p class="empty-title">{{ __('Start a conversation!') }}</p></div>
                    @endforelse
                </div>
                <div class="card-footer">
                    <form action="{{ route('chat.guest.send') }}" method="POST">
                        @csrf
                        <div class="input-group">
                            <input type="text" name="body" placeholder="{{ __('Type your message...') }}" class="form-control" required maxlength="10000" autocomplete="off">
                            <button type="submit" class="btn btn-primary">{{ __('Send') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const container = document.getElementById('chat-container');
        if (!container) return;
        container.scrollTop = container.scrollHeight;

        function render(messages) {
            container.innerHTML = '';
            (messages || []).forEach((msg) => {
                if (msg.sender_type === 'system') {
                    const sys = document.createElement('div');
                    sys.className = 'text-center text-muted small my-2';
                    sys.textContent = msg.body;
                    container.appendChild(sys);
                    return;
                }
                const isCustomer = msg.sender_type === 'customer';
                const row = document.createElement('div');
                row.className = 'd-flex ' + (isCustomer ? 'justify-content-end' : 'justify-content-start') + ' mb-2';
                const bubble = document.createElement('div');
                bubble.className = 'rounded-3 px-3 py-2 ' + (isCustomer ? 'bg-primary text-white' : 'bg-secondary-lt');
                bubble.style.maxWidth = '75%';
                const who = document.createElement('div');
                who.className = 'small fw-bold mb-1';
                who.textContent = msg.sender_type === 'ai' ? 'AI Assistant' : (isCustomer ? 'You' : 'Support');
                const text = document.createElement('div');
                text.className = 'small';
                text.style.whiteSpace = 'pre-line';
                text.textContent = msg.body;
                const time = document.createElement('div');
                time.className = 'small mt-1 ' + (isCustomer ? 'text-white-50' : 'text-secondary');
                time.textContent = msg.created_at || '';
                bubble.append(who, text, time);
                row.appendChild(bubble);
                container.appendChild(row);
            });
            container.scrollTop = container.scrollHeight;
        }

        async function poll() {
            try {
                const res = await fetch('{{ route('chat.guest.messages') }}', {headers: {'Accept': 'application/json'}});
                if (res.ok) {
                    const json = await res.json();
                    render(json.data);
                }
            } catch (e) {}
        }
        setInterval(poll, 3000);
    })();
    </script>
</x-app-layout>
