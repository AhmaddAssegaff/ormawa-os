<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AcceptPendingInvitations;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // RolePermissionSeeder normally creates this role (with its
            // permissions) during seeding. firstOrCreate keeps registration
            // from failing with RoleDoesNotExist on a database that was
            // migrated but never seeded; the transaction ensures a failure
            // here cannot leave an orphan user behind.
            $user->assignRole(Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']));

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        app(AcceptPendingInvitations::class)->handle($user);

        $organization = $user->firstOrganization();

        return $organization
            ? redirect()->route('workspace.dashboard', $organization)
            : redirect()->route('onboarding');
    }
}
