<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminBulkMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class BulkEmailController extends Controller
{
    public function index(): View
    {
        $roles = Role::orderBy('name')->pluck('name');

        return view('admin.users.bulk-email', [
            'roles' => $roles,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'active_only' => ['nullable', 'boolean'],
        ]);

        $query = User::query()
            ->when(! empty($validated['roles']), function ($q) use ($validated) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', $validated['roles']));
            })
            ->when($request->boolean('active_only', true), fn ($q) => $q->where('is_active', true));

        $sent = 0;

        $query->chunkById(100, function ($users) use ($validated, &$sent) {
            foreach ($users as $user) {
                if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                Mail::to($user->email)->queue(new AdminBulkMail($validated['subject'], $validated['body']));
                $sent++;
            }
        });

        return back()->with('success', "Bulk email queued for {$sent} user(s).");
    }
}
