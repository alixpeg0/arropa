<?php

namespace App\Http\Controllers;

use App\Models\{Notification, PushSubscription};
use App\Services\WebPushService;
use Illuminate\Http\Request;

class PushController
{
    public function store(Request $r)
    {
        $data = $r->validate([
            'endpoint' => ['required', 'string', 'max:1000', 'regex:'.WebPushService::HOSTS],
            'keys.p256dh' => 'required|string|max:200', 'keys.auth' => 'required|string|max:100',
        ]);
        PushSubscription::updateOrCreate(['endpoint_hash' => hash('sha256', $data['endpoint'])], [
            'user_id' => $r->user()->id, 'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth'],
        ]);
        Notification::create(['user_id' => $r->user()->id, 'url' => '/panel', 'message' => 'Avisos activados en este dispositivo.']);

        return back()->with('ok', 'Avisos activados.');
    }
}
