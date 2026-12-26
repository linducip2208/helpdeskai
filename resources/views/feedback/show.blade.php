<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">
            <a href="{{ route('feedback.index') }}" class="text-muted">&larr;</a>
            {{ $post->title }}
        </h2>
    </x-slot>

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-secondary-lt">{{ ucfirst(str_replace('_', ' ', $post->status)) }}</span>
                        <span class="text-muted small">{{ $post->user?->name }} &middot; {{ $post->created_at?->diffForHumans() }}</span>
                    </div>
                    <div class="mb-4" style="white-space: pre-line;">{{ $post->body }}</div>

                    @auth
                        <form action="{{ route('feedback.vote', $post) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn {{ $hasVoted ? 'btn-primary' : '' }}">
                                &#9650; {{ $hasVoted ? __('Voted') : __('Vote') }} ({{ $post->votes_count }})
                            </button>
                        </form>
                    @else
                        <p class="text-muted mb-2">{{ __('Votes') }}: {{ $post->votes_count }}</p>
                        <a href="{{ route('login') }}" class="btn">{{ __('Log in to vote') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
