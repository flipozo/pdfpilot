<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class QuickLoginController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_if(app()->isProduction(), 403);
        abort_unless((bool) config('auth.one_click_login'), 403);

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:admin,user'],
        ]);

        $isAdmin = $validated['role'] === 'admin';
        $roleName = $isAdmin ? 'admin' : 'user';

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('user', 'web');

        $user = User::query()->firstOrCreate(
            ['email' => $isAdmin ? 'admin@example.com' : 'test@example.com'],
            [
                'name' => $isAdmin ? 'Admin User' : 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if ($user->email_verified_at === null) {
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();
        }

        if (! $user->hasRole($roleName) || $user->roles()->count() !== 1) {
            $user->syncRoles([$roleName]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($isAdmin) {
            return Inertia::location(route('admin.dashboard'));
        }

        return redirect()->intended(route('dashboard'));
    }
}
