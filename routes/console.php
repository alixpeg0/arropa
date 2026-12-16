<?php

use App\Models\{Role, User};
use App\Models\PaymentRequest;
use App\Services\PeyPaymentService;
use Illuminate\Support\Facades\{Artisan, Schedule};

Artisan::command('pey:reconcile', function (PeyPaymentService $pey) {
    foreach (PaymentRequest::where('status', 'pendiente')->where('created_at', '>', now()->subDays(2))->get() as $payment) {
        try {
            $pey->reconcile($payment);
        } catch (\Throwable $e) {
            report($e);
        }
    }
    $this->info('Conciliación terminada');
})->purpose('Confirma con Pey los cobros pendientes');

Artisan::command('viajanda:admin {email=admin@viajanda.local}', function (string $email) {
    $password = $this->secret('Contraseña nueva (mínimo 12 caracteres)');
    if (strlen((string) $password) < 12) {
        $this->error('Contraseña demasiado corta');

        return 1;
    }
    $user = User::updateOrCreate(['email' => $email], ['name' => 'Administrador', 'password' => $password]);
    $user->roles()->syncWithoutDetaching([Role::firstOrCreate(['name' => 'admin'])->id]);
    $this->info('Administrador configurado');
});

// Recordatorios: cada aviso se manda una sola vez.
Artisan::command('viajanda:remind', function () {
    $quotas = App\Models\SavingsContribution::with('member', 'schedule.group')->where('status', 'pendiente')
        ->whereHas('schedule', fn ($q) => $q->whereDate('due_at', '<=', today()->addDays(2)))->get();
    foreach ($quotas as $quota) {
        $group = $quota->schedule->group;
        $late = $quota->schedule->due_at->lt(today());
        if ($group->status !== 'activa' || (! $late && $quota->reminded_at)) {
            continue;
        }
        App\Models\Notification::create(['user_id' => $quota->member->user_id, 'url' => "/tandas/{$group->slug}",
            'message' => ($late ? 'Cuota atrasada' : 'Tu cuota vence pronto')." en «{$group->name}»: \${$quota->amount} ({$quota->schedule->due_at->format('d/m/Y')})."]);
        $quota->update(['reminded_at' => now()] + ($late ? ['status' => 'atrasada'] : []));
    }
    $campaigns = App\Models\Campaign::where('status', 'activa')->whereNull('reminded_at')
        ->whereDate('ends_at', '>=', today())->whereDate('ends_at', '<=', today()->addDays(3))->get();
    foreach ($campaigns as $campaign) {
        App\Models\Notification::create(['user_id' => $campaign->user_id, 'url' => "/campanas/{$campaign->slug}",
            'message' => "«{$campaign->title}» termina el {$campaign->ends_at->format('d/m/Y')}."]);
        $campaign->update(['reminded_at' => now()]);
    }
    $this->info("Revisadas {$quotas->count()} cuotas y {$campaigns->count()} campañas");
});

// Genera las llaves de avisos push y las guarda en .env sin mostrarlas.
Artisan::command('push:keys', function () {
    $path = base_path('.env');
    $env = file_get_contents($path);
    if (preg_match('/^VAPID_PRIVATE_KEY=.+/m', $env)) {
        return $this->info('Las llaves ya existen');
    }
    $keys = Minishlink\WebPush\VAPID::createVapidKeys();
    $env = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\R?/m', '', $env);
    file_put_contents($path, rtrim($env)."\nVAPID_PUBLIC_KEY={$keys['publicKey']}\nVAPID_PRIVATE_KEY={$keys['privateKey']}\n");
    $this->info('Llaves creadas en .env');
});

Schedule::command('viajanda:remind')->hourly();
Schedule::command('pey:reconcile')->everyFiveMinutes()->withoutOverlapping();
