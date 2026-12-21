<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? array_merge(
                    $user->only([
                    'id', 'name', 'email', 'email_verified_at', 'username',
                    'avatar', 'cover_photo', 'bio', 'location', 'website',
                    'first_name', 'last_name', 'middle_name',
                    'profession', 'workplace', 'marital_status',
                    'is_admin',
                ]),
                    [
                        'avatar_url'       => $user->avatar_url,
                        'cover_photo_url'  => $user->cover_photo_url,
                        'birth_date'       => $user->birth_date?->format('Y-m-d'),
                    ]
                ) : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
