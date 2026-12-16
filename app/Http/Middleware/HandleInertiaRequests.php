<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return parent::share($request) + [
            'auth' => $user ? ['name' => $user->name, 'phone' => $user->phone, 'roles' => $user->roles->pluck('name')] : null,
            'vapid' => config('push.public_key'),
            'flash' => ['ok' => fn () => $request->session()->get('ok')],
        ];
    }
}
