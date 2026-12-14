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
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'is_admin', 'created_at']),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default()],
            'is_admin' => ['boolean'],
        ], [], $this->attributes());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => $request->boolean('is_admin'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Account voor {$user->name} aangemaakt."]);

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('beheer/gebruiker-bewerken', [
            'user' => $user->only(['id', 'name', 'email', 'is_admin']),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => ['nullable', 'string', Password::default()],
            'is_admin' => ['boolean'],
        ], [], $this->attributes());

        $isAdmin = $request->boolean('is_admin');

        // Never let a beheerder take away their own beheerder role (so there is always one left).
        if ($user->is($request->user()) && ! $isAdmin) {
            return back()->withErrors(['is_admin' => 'Je kunt jezelf geen gewone gebruiker maken.']);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_admin' => $isAdmin,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account opgeslagen.']);

        return to_route('admin.users.index');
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
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'name' => 'naam',
            'email' => 'e-mailadres',
            'password' => 'wachtwoord',
        ];
    }
}
