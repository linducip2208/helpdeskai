@extends('layouts.admin')
@section('title', 'KB Gaps')
@section('content')

<div class="card">
    <div class="card-header">
        <h3 class="card-title">KB Gap Suggestions</h3>
        <div class="card-actions">
            <a href="{{ route('admin.kb-gaps.index', ['status' => 'open']) }}" class="btn btn-sm">Open</a>
            <a href="{{ route('admin.kb-gaps.index') }}" class="btn btn-sm">All</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Suggested Article</th>
                    <th>Topic</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gaps ?? [] as $gap)
                    <tr>
                        <td>
                            <strong>{{ $gap->suggested_title }}</strong>
                            <div class="text-muted small">{{ $gap->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="text-muted">{{ $gap->topic }}</td>
                        <td><span class="badge bg-{{ $gap->priority === 'high' ? 'red' : ($gap->priority === 'low' ? 'secondary' : 'yellow') }}-lt">{{ ucfirst($gap->priority) }}</span></td>
                        <td>{{ ucfirst($gap->status) }}</td>
                        <td class="text-muted small">{{ \Illuminate\Support\Str::limit($gap->reason, 90) }}</td>
                        <td class="text-end">
                            @if($gap->status !== 'converted')
                                <form action="{{ route('admin.kb-gaps.create-article', $gap) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Create draft</button>
                                </form>
                            @endif
                            @if($gap->status === 'open')
                                <form action="{{ route('admin.kb-gaps.dismiss', $gap) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm">Dismiss</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <p class="empty-title">No KB gap suggestions yet</p>
                                <p class="empty-subtitle text-muted">Run <code>php artisan kb:gaps</code> (weekly scheduled) with AI feature <code>kb.gap</code> configured.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $gaps->links() }}</div>
</div>

@endsection
