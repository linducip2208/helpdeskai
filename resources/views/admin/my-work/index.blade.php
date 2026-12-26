@extends('layouts.admin')
@section('title', __('My Work'))
@section('content')

<section class="card my-work-todo mb-4" aria-labelledby="my-todo-heading">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 id="my-todo-heading" class="card-title mb-1">{{ __('My To-do') }}</h2>
            <p class="text-muted small mb-0">{{ __('Personal follow-ups, separate from the shared ticket queue.') }}</p>
        </div>
        <span class="badge bg-primary-lt">{{ $todos->where('status', '!=', 'done')->count() }} {{ __('open') }}</span>
    </div>

    <div class="card-body border-bottom">
        <form method="POST" action="{{ route('admin.my-work.todos.store') }}">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="todo-title">{{ __('Task') }}</label>
                    <input id="todo-title" name="title" type="text" maxlength="160" class="form-control"
                           value="{{ old('title') }}" placeholder="{{ __('What needs to be done?') }}" required>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label" for="todo-description">{{ __('Notes (optional)') }}</label>
                    <input id="todo-description" name="description" type="text" maxlength="2000" class="form-control"
                           value="{{ old('description') }}" placeholder="{{ __('Add a little context') }}">
                </div>
                <div class="col-8 col-md-4 col-lg-2">
                    <label class="form-label" for="todo-due-at">{{ __('Due date') }}</label>
                    <input id="todo-due-at" name="due_at" type="datetime-local" class="form-control"
                           value="{{ old('due_at') }}">
                </div>
                <div class="col-4 col-md-2 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <svg width="18" height="18" class="me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        {{ __('Add task') }}
                    </button>
                </div>
            </div>
            @if ($errors->any())
                <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first() }}</div>
            @endif
        </form>
    </div>

    <div class="list-group list-group-flush">
        @forelse ($todos as $todo)
            <div class="list-group-item py-3">
                <div class="d-flex align-items-start gap-3">
                    <form method="POST" action="{{ route('admin.my-work.todos.update', $todo) }}" class="pt-1">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="title" value="{{ $todo->title }}">
                        <input type="hidden" name="description" value="{{ $todo->description }}">
                        <input type="hidden" name="due_at" value="{{ $todo->due_at?->format('Y-m-d\TH:i') }}">
                        <input type="hidden" name="status" value="{{ $todo->status === 'done' ? 'pending' : 'done' }}">
                        <button type="submit"
                                class="btn btn-icon {{ $todo->status === 'done' ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                aria-label="{{ $todo->status === 'done' ? __('Reopen task') : __('Mark task complete') }}"
                                title="{{ $todo->status === 'done' ? __('Reopen task') : __('Mark task complete') }}">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @if ($todo->status === 'done')
                                    <path d="m5 12 4 4L19 6"/>
                                @else
                                    <circle cx="12" cy="12" r="9"/>
                                @endif
                            </svg>
                        </button>
                    </form>

                    <div class="flex-fill min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <strong class="{{ $todo->status === 'done' ? 'text-muted text-decoration-line-through' : '' }}">{{ $todo->title }}</strong>
                            <span class="badge {{ $todo->status === 'done' ? 'bg-green-lt' : ($todo->status === 'in_progress' ? 'bg-blue-lt' : 'bg-secondary-lt') }}">
                                {{ $todo->status === 'in_progress' ? __('In progress') : __(ucfirst($todo->status)) }}
                            </span>
                            @if ($todo->due_at)
                                <time datetime="{{ $todo->due_at->toIso8601String() }}"
                                      class="small {{ $todo->status !== 'done' && $todo->due_at->isPast() ? 'text-danger' : 'text-muted' }}">
                                    {{ __('Due') }} {{ $todo->due_at->format('M j, Y · g:i A') }}
                                </time>
                            @endif
                        </div>
                        @if ($todo->description)
                            <p class="text-muted small mb-0 mt-1">{{ $todo->description }}</p>
                        @endif

                        <details class="mt-2">
                            <summary class="small text-primary">{{ __('Edit task') }}</summary>
                            <form method="POST" action="{{ route('admin.my-work.todos.update', $todo) }}" class="row g-2 mt-1">
                                @csrf
                                @method('PATCH')
                                <div class="col-12 col-lg-4">
                                    <label class="form-label small" for="todo-title-{{ $todo->id }}">{{ __('Task') }}</label>
                                    <input id="todo-title-{{ $todo->id }}" name="title" type="text" maxlength="160"
                                           class="form-control form-control-sm" value="{{ $todo->title }}" required>
                                </div>
                                <div class="col-12 col-lg-3">
                                    <label class="form-label small" for="todo-description-{{ $todo->id }}">{{ __('Notes') }}</label>
                                    <input id="todo-description-{{ $todo->id }}" name="description" type="text" maxlength="2000"
                                           class="form-control form-control-sm" value="{{ $todo->description }}">
                                </div>
                                <div class="col-12 col-md-6 col-lg-2">
                                    <label class="form-label small" for="todo-due-at-{{ $todo->id }}">{{ __('Due date') }}</label>
                                    <input id="todo-due-at-{{ $todo->id }}" name="due_at" type="datetime-local"
                                           class="form-control form-control-sm" value="{{ $todo->due_at?->format('Y-m-d\TH:i') }}">
                                </div>
                                <div class="col-8 col-md-4 col-lg-2">
                                    <label class="form-label small" for="todo-status-{{ $todo->id }}">{{ __('Status') }}</label>
                                    <select id="todo-status-{{ $todo->id }}" name="status" class="form-select form-select-sm">
                                        <option value="pending" @selected($todo->status === 'pending')>{{ __('Pending') }}</option>
                                        <option value="in_progress" @selected($todo->status === 'in_progress')>{{ __('In progress') }}</option>
                                        <option value="done" @selected($todo->status === 'done')>{{ __('Done') }}</option>
                                    </select>
                                </div>
                                <div class="col-4 col-md-2 col-lg-1 d-grid align-self-end">
                                    <button type="submit" class="btn btn-sm btn-primary">{{ __('Save') }}</button>
                                </div>
                            </form>
                        </details>
                    </div>

                    <form method="POST" action="{{ route('admin.my-work.todos.destroy', $todo) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-icon btn-ghost-danger"
                                aria-label="{{ __('Delete task: :title', ['title' => $todo->title]) }}"
                                title="{{ __('Delete task') }}">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 11v5m4-5v5"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="list-group-item text-muted py-4 text-center">
                {{ __('No personal tasks yet. Add one above to keep a follow-up in view.') }}
            </div>
        @endforelse
    </div>
</section>

<div class="row row-cards">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('My Tickets') }} ({{ $assigned->count() }})</h3></div>
            <div class="list-group list-group-flush">
                @forelse($assigned as $ticket)
                <a href="{{ route('admin.tickets.show', $ticket) }}" class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate"><strong>{{ $ticket->uid }}</strong> — {{ $ticket->subject }}</div>
                        <div class="col-auto"><span class="badge bg-blue-lt">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span></div>
                    </div>
                </a>
                @empty
                <div class="list-group-item text-muted">{{ __('Nothing assigned. Enjoy the calm.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Unassigned') }} ({{ $unassigned->count() }})</h3></div>
            <div class="list-group list-group-flush">
                @forelse($unassigned as $ticket)
                <a href="{{ route('admin.tickets.show', $ticket) }}" class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate"><strong>{{ $ticket->uid }}</strong> — {{ $ticket->subject }}</div>
                        <div class="col-auto text-muted small">{{ $ticket->department->name ?? '' }}</div>
                    </div>
                </a>
                @empty
                <div class="list-group-item text-muted">{{ __('Queue is clear.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('SLA At Risk') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse($atRisk as $ticket)
                <a href="{{ route('admin.tickets.show', $ticket) }}" class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate"><strong>{{ $ticket->uid }}</strong> — {{ $ticket->subject }}</div>
                        <div class="col-auto"><span class="badge bg-yellow-lt">{{ __('at risk') }}</span></div>
                    </div>
                </a>
                @empty
                <div class="list-group-item text-muted">{{ __('No tickets at risk.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Overdue') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse($overdue as $ticket)
                <a href="{{ route('admin.tickets.show', $ticket) }}" class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate"><strong>{{ $ticket->uid }}</strong> — {{ $ticket->subject }}</div>
                        <div class="col-auto"><span class="badge bg-red-lt">{{ __('breached') }}</span></div>
                    </div>
                </a>
                @empty
                <div class="list-group-item text-muted">{{ __('No overdue tickets.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('High Priority') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse($highPriority as $ticket)
                <a href="{{ route('admin.tickets.show', $ticket) }}" class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate"><strong>{{ $ticket->uid }}</strong> — {{ $ticket->subject }}</div>
                        <div class="col-auto"><span class="badge bg-red-lt">urgent</span></div>
                    </div>
                </a>
                @empty
                <div class="list-group-item text-muted">{{ __('No urgent tickets.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('My Recent Activity') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse($activity as $log)
                <div class="list-group-item">
                    <div class="row align-items-center">
                        <div class="col text-truncate">{{ $log->action }} — {{ $log->target_label }}</div>
                        <div class="col-auto text-muted small">{{ $log->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                <div class="list-group-item text-muted">{{ __('No recent activity.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
