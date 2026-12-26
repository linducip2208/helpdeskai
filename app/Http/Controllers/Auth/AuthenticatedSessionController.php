<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const DEMO_ACCOUNTS = [
        ['email' => 'admin@helpdesk.test', 'role' => 'admin', 'label' => 'Administrator'],
        ['email' => 'manager@helpdesk.test', 'role' => 'manager', 'label' => 'Manager'],
        ['email' => 'agent@helpdesk.test', 'role' => 'agent', 'label' => 'Support agent'],
        ['email' => 'customer@helpdesk.test', 'role' => 'customer', 'label' => 'Customer'],
    ];

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'demoAccounts' => $this->demoAccounts(),
        ]);
    }

    /**
     * Only expose the fixed, seeded test identities on a local debug instance.
     *
     * @return Collection<int, array{email: string, label: string, name: string, password: string}>
     */
    private function demoAccounts(): Collection
    {
        if (config('app.env') !== 'local' || ! config('app.debug')) {
            return collect();
        }

        $definitions = collect(self::DEMO_ACCOUNTS);
        $users = User::query()
            ->with('roles:id,name')
            ->whereIn('email', $definitions->pluck('email'))
            ->where('is_active', true)
            ->get(['id', 'name', 'email'])
            ->keyBy('email');

        return $definitions
            ->filter(function (array $account) use ($users): bool {
                $user = $users->get($account['email']);

                return $user !== null && $user->hasRole($account['role']);
            })
            ->map(fn (array $account): array => [
                'email' => $account['email'],
                'label' => __($account['label']),
                'name' => $users->get($account['email'])->name,
                'password' => 'password',
            ])
            ->values();
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if ($request->user()?->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('Your account is pending approval or has been disabled.'),
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('2fa_passed');

        if ($request->user()?->two_factor_confirmed_at) {
            return redirect()->route('two-factor.challenge');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
