<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MyWorkController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $open = ['open', 'in_progress', 'waiting'];

        $assigned = Ticket::with(['department:id,name'])
            ->where('assigned_to', $userId)
            ->whereIn('status', $open)
            ->latest()
            ->take(10)
            ->get();

        $unassigned = Ticket::with(['department:id,name'])
            ->whereNull('assigned_to')
            ->whereIn('status', $open)
            ->latest()
            ->take(10)
            ->get();

        $atRisk = Ticket::where('assigned_to', $userId)
            ->whereNotNull('sla_warned_at')
            ->where('sla_breached', false)
            ->whereIn('status', $open)
            ->latest('sla_due_at')
            ->take(10)
            ->get();

        $overdue = Ticket::where('assigned_to', $userId)
            ->where('sla_breached', true)
            ->whereIn('status', $open)
            ->latest('sla_due_at')
            ->take(10)
            ->get();

        $highPriority = Ticket::where('priority', 'urgent')
            ->whereIn('status', $open)
            ->latest()
            ->take(10)
            ->get(['id', 'uid', 'subject', 'status', 'assigned_to', 'created_at']);

        $waiting = Ticket::where('status', 'waiting')
            ->latest()
            ->take(10)
            ->get(['id', 'uid', 'subject', 'assigned_to', 'updated_at']);

        $activity = ActivityLog::with('user:id,name')
            ->where('user_id', $userId)
            ->latest()
            ->take(10)
            ->get();

        $todos = Todo::query()
            ->where('user_id', $userId)
            ->orderByRaw("CASE WHEN status = 'done' THEN 1 ELSE 0 END")
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('updated_at')
            ->get();

        return view('admin.my-work.index', compact(
            'assigned', 'unassigned', 'atRisk', 'overdue', 'highPriority', 'waiting', 'activity', 'todos'
        ));
    }

    public function storeTodo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['nullable', 'date'],
        ]);

        Todo::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        return back()->with('success', __('To-do created.'));
    }

    public function updateTodo(Request $request, Todo $todo): RedirectResponse
    {
        $this->ensureTodoOwner($request, $todo);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'done'])],
        ]);

        $validated['completed_at'] = $validated['status'] === 'done'
            ? ($todo->completed_at ?? now())
            : null;

        $todo->update($validated);

        return back()->with('success', __('To-do updated.'));
    }

    public function destroyTodo(Request $request, Todo $todo): RedirectResponse
    {
        $this->ensureTodoOwner($request, $todo);
        $todo->delete();

        return back()->with('success', __('To-do deleted.'));
    }

    private function ensureTodoOwner(Request $request, Todo $todo): void
    {
        abort_unless($todo->user_id === $request->user()->id, 404);
    }
}
