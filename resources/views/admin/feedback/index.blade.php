@extends('layouts.admin')
@section('title', __('Feedback Board'))
@section('content')

<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ __('Feedback Board') }}</h3>
        <div class="card-actions">
            <a href="{{ route('feedback.index') }}" class="btn btn-sm">{{ __('Open public board') }}</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Author') }}</th>
                    <th>{{ __('Votes') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Manage') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                    <tr>
                        <td>
                            <a href="{{ route('feedback.show', $post) }}" class="fw-bold">{{ $post->title }}</a>
                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($post->body, 90) }}</div>
                        </td>
                        <td class="text-muted">{{ $post->user?->name }}</td>
                        <td>{{ $post->votes_count }}</td>
                        <td>
                            <form action="{{ route('admin.feedback.update', $post) }}" method="POST" class="d-flex gap-2 align-items-center">
                                @csrf @method('PUT')
                                <select name="status" class="form-select form-select-sm" style="max-width: 9rem;">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st }}" {{ $post->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <label class="form-check m-0">
                                    <input type="checkbox" name="is_pinned" value="1" class="form-check-input" {{ $post->is_pinned ? 'checked' : '' }}>
                                </label>
                                <button type="submit" class="btn btn-sm">{{ __('Save') }}</button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('admin.feedback.destroy', $post) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this feedback post?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><p class="empty-title">{{ __('No feedback yet.') }}</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $posts->links() }}</div>
</div>

@endsection
