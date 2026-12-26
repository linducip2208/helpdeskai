<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ __('Knowledge Base') }}</h2>
    </x-slot>

    <div class="row justify-content-center mb-3">
        <div class="col-12 col-lg-8">
            <form action="{{ route('knowledge-base.search') }}" method="GET" id="kb-search-form">
                <div class="input-group input-group-lg">
                    <input type="text" name="q" id="kb-q" value="{{ request('q') }}" placeholder="Search the knowledge base..." class="form-control">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <button type="button" class="btn" id="kb-ai-search-btn">✨ AI Search</button>
                </div>
            </form>
            <div id="kb-ai-results" class="mt-3 d-none"></div>
        </div>
    </div>

    <div class="row row-cards mb-3">
        @forelse($categories ?? [] as $category)
        <div class="col-12 col-sm-6 col-lg-4">
            <a href="{{ route('knowledge-base.category', $category) }}" class="card card-link">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <span class="avatar me-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </span>
                        <h3 class="card-title mb-0">{{ $category->name }}</h3>
                    </div>
                    <p class="text-secondary mb-0">{{ $category->articles_count ?? 0 }} articles</p>
                </div>
            </a>
        </div>
        @empty
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="empty">
                        <p class="empty-title">No categories yet</p>
                    </div>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    <h3 class="card-title mb-2">Popular Articles</h3>
    <div class="row row-cards">
        @forelse($featuredArticles ?? [] as $article)
        <div class="col-12 col-md-6">
            <a href="{{ route('knowledge-base.show', $article) }}" class="card card-link">
                <div class="card-body">
                    <h4 class="card-title">{{ $article->title }}</h4>
                    <p class="text-secondary mb-0">{{ Str::limit($article->excerpt ?? '', 80) }}</p>
                </div>
            </a>
        </div>
        @empty
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="empty">
                        <p class="empty-title">No articles yet</p>
                    </div>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    <script>
    (function () {
        const btn = document.getElementById('kb-ai-search-btn');
        const input = document.getElementById('kb-q');
        const box = document.getElementById('kb-ai-results');
        if (!btn || !input || !box) return;
        btn.addEventListener('click', async () => {
            const q = (input.value || '').trim();
            if (q.length < 2) return;
            box.classList.remove('d-none');
            box.innerHTML = '<div class="text-muted small">Searching with AI...</div>';
            try {
                const res = await fetch('{{ route('knowledge-base.ai-search') }}?q=' + encodeURIComponent(q), {headers: {'Accept': 'application/json'}});
                const json = await res.json();
                const articles = json?.data?.articles || [];
                box.innerHTML = '';
                const head = document.createElement('div');
                head.className = 'text-muted small mb-2';
                head.textContent = articles.length ? 'AI-ranked results:' : 'No relevant articles found.';
                box.appendChild(head);
                articles.forEach((article) => {
                    const link = document.createElement('a');
                    link.href = '/knowledge-base/' + encodeURIComponent(article.slug);
                    link.className = 'd-block mb-1';
                    link.textContent = article.title;
                    box.appendChild(link);
                });
            } catch (e) {
                box.innerHTML = '<div class="text-danger small">AI search failed.</div>';
            }
        });
    })();
    </script>
</x-app-layout>
