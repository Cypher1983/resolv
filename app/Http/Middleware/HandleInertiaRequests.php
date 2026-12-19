<?php

namespace App\Http\Middleware;

use App\Services\TestingMode;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appVersion' => config('app.version'),
            // Guests and customers are always light; staff see the theme they chose.
            'theme' => $user ? $user->effectiveTheme() : 'light',
            'auth' => [
                'user' => $user ? [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                    'is_available' => (bool) $user->is_available,
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                ] : null,
            ],
            // Staff see a banner while testing mode is on; only admins see the addresses.
            'testingMode' => fn () => $user && in_array($user->role, ['admin', 'agent'], true) && TestingMode::enabled()
                ? ['recipients' => $user->hasRole('admin') ? TestingMode::recipients() : null]
                : null,
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error'   => fn() => $request->session()->get('error'),
                'confirm' => fn() => $request->session()->get('confirm'),
            ],
        ];
    }
}
