<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ __('Feedback Board') }}</h2>
    </x-slot>

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <a href="{{ route('feedback.index') }}" class="btn btn-sm {{ $status === '' ? 'btn-primary' : '' }}">{{ __('All') }}</a>
                @foreach($statuses as $st)
                    <a href="{{ route('feedback.index', ['status' => $st]) }}" class="btn btn-sm {{ $status === $st ? 'btn-primary' : '' }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</a>
                @endforeach
            </div>

            @forelse($posts as $post)
                <div class="card mb-3">
                    <div class="card-body d-flex gap-3">
                        <form action="{{ route('feedback.vote', $post) }}" method="POST" class="text-center" style="min-width: 3.5rem;">
                            @csrf
                            <button type="submit" class="btn btn-sm w-100 {{ in_array($post->id, $votedIds, true) ? 'btn-primary' : '' }}" aria-label="{{ __('Vote') }}">
                                &#9650;
                                <span class="d-block small">{{ $post->votes_count }}</span>
                            </button>
                        </form>
                        <div class="flex-fill">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                @if($post->is_pinned)<span class="badge bg-blue-lt">{{ __('Pinned') }}</span>@endif
                                <span class="badge bg-secondary-lt">{{ ucfirst(str_replace('_', ' ', $post->status)) }}</span>
                            </div>
                            <h3 class="card-title mb-1">
                                <a href="{{ route('feedback.show', $post) }}">{{ $post->title }}</a>
                            </h3>
                            <p class="text-muted small mb-0">{{ $post->user?->name }} &middot; {{ $post->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty">
                    <p class="empty-title">{{ __('No feedback yet.') }}</p>
                    <p class="empty-subtitle text-muted">{{ __('Share an idea or report what could be better.') }}</p>
                </div>
            @endforelse

            <div class="mt-3">{{ $posts->links() }}</div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('Submit feedback') }}</h3></div>
                <div class="card-body">
                    @auth
                        <form action="{{ route('feedback.store') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="feedback-title">{{ __('Title') }}</label>
                                <input type="text" name="title" id="feedback-title" class="form-control" maxlength="160" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="feedback-body">{{ __('Details') }}</label>
                                <textarea name="body" id="feedback-body" rows="4" class="form-control" maxlength="5000" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">{{ __('Submit') }}</button>
                        </form>
                    @else
                        <p class="text-muted mb-3">{{ __('Log in to submit feedback and vote.') }}</p>
                        <a href="{{ route('login') }}" class="btn btn-primary w-100">{{ __('Log in') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
