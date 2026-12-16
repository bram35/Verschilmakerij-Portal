<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('beheer/gebruikers', [
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'role', 'deactivated_at', 'created_at']),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default()],
            'role' => ['required', Rule::in(User::ROLES)],
        ], [], $this->attributes());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Account voor {$user->name} aangemaakt."]);

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('beheer/gebruiker-bewerken', [
            'user' => [
                ...$user->only(['id', 'name', 'email', 'role']),
                'is_active' => $user->is_active,
            ],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->normalizeEmail($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => ['nullable', 'string', Password::default()],
            'role' => ['required', Rule::in(User::ROLES)],
        ], [], $this->attributes());

        // Never let a beheerder take away their own beheerder role (so there is always one left).
        if ($user->is($request->user()) && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'Je kunt je eigen rol niet veranderen.']);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account opgeslagen.']);

        return to_route('admin.users.index');
    }

    /**
     * A deactivated account keeps all its data but can no longer log in.
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Je kunt je eigen account niet deactiveren.']);
        }

        $user->forceFill(['deactivated_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Account van {$user->name} gedeactiveerd."]);

        return back();
    }

    public function activate(User $user): RedirectResponse
    {
        $user->forceFill(['deactivated_at' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Account van {$user->name} weer geactiveerd."]);

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Je kunt je eigen account hier niet verwijderen.']);
        }

        $user->files->each->delete();
        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account verwijderd.']);

        return to_route('admin.users.index');
    }

    /**
     * "Jan@Waardelab.nl " and "jan@waardelab.nl" are the same address.
     */
    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'name' => 'naam',
            'email' => 'e-mailadres',
            'password' => 'wachtwoord',
            'role' => 'rol',
        ];
    }
}
