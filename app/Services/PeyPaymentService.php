<?php

namespace App\Services;

use App\Models\{Campaign, CampaignContribution, Notification, PaymentRequest, PaymentTransaction, SavingsContribution};
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\{DB, Http, Log};

/**
 * Integración con Pey (https://docs.pey.mx): cobros CoDi por QR y notificación push.
 * Una aportación solo se acredita con datos de Pey: consulta a la API o webhook firmado.
 */
class PeyPaymentService
{
    public const EXPIRES_SECONDS = 900;

    public function enabled(): bool
    {
        return filled(config('pey.key'));
    }

    /** Envía la solicitud a Pey. No reintenta: la API no documenta idempotencia. */
    public function send(PaymentRequest $request, ?string $phone = null): void
    {
        $body = array_filter([
            'amount' => (float) $request->amount,
            'concept' => mb_substr('Arropa '.$request->title(), 0, 40),
            'expiration' => self::EXPIRES_SECONDS,
            'metadata' => ['reference' => $request->reference],
            'bankAccountId' => $request->campaign?->pey_bank_account_id,
        ]);
        try {
            if ($request->channel === 'push') {
                $data = $this->http()->post('/codi/pn', $body + ['phoneNumber' => $phone])->throw()->json();
                $request->provider_id = $data['transactionId'];
            } else {
                $data = $this->http()->post('/codi/qr', $body + ['generateImage' => true])->throw()->json();
                $request->provider_id = $data['id'];
                $request->qr_image = $data['qrImage'];
            }
        } catch (\Throwable $e) {
            Log::error('Pey: no se pudo crear el cobro', ['reference' => $request->reference, 'error' => $e->getMessage()]);
            $request->update(['status' => 'error']);
            throw $e;
        }
        $request->status = 'pendiente';
        $request->expires_at = now()->addSeconds(self::EXPIRES_SECONDS);
        $request->save();
    }

    /** Conciliación: pregunta a Pey qué se ha pagado. */
    public function reconcile(PaymentRequest $request): void
    {
        if (! $request->provider_id) {
            return;
        }
        $id = rawurlencode($request->provider_id);
        if ($request->channel === 'push') {
            $items = [$this->http()->get("/transaction/$id")->throw()->json()];
        } else {
            $items = [];
            $next = null;
            do {
                $page = $this->http()->get("/transaction/codi/qr/$id", array_filter(['nextToken' => $next]))->throw()->json();
                $items = array_merge($items, $page['items'] ?? []);
                $next = $page['nextToken'] ?? null;
            } while ($next);
        }
        foreach ($items as $item) {
            if (($item['status'] ?? null) === 'PAID') {
                $this->credit($request, $item['id'], $item['amount'], $item['datePaid'] ?? null, 'consulta');
            }
        }
        if ($request->fresh()->status === 'pendiente' && $request->expires_at?->isPast()) {
            $request->update(['status' => 'expirada']);
        }
    }

    /** Acredita una transacción una sola vez, con bloqueo de la campaña. */
    public function credit(PaymentRequest $request, string $transactionId, float $amount, ?int $paidAt, string $via): bool
    {
        return DB::transaction(function () use ($request, $transactionId, $amount, $paidAt, $via) {
            $campaign = $request->campaign_id ? Campaign::lockForUpdate()->findOrFail($request->campaign_id) : null;
            $quota = $campaign ? null : SavingsContribution::lockForUpdate()->findOrFail($request->savings_contribution_id);
            if (PaymentTransaction::where('provider_transaction_id', $transactionId)->exists()) {
                return false;
            }
            $transaction = $request->transactions()->create([
                'provider_transaction_id' => $transactionId, 'amount' => $amount, 'confirmed_by' => $via,
                'paid_at' => $paidAt ? \Illuminate\Support\Carbon::createFromTimestamp($paidAt) : now(),
            ]);
            if (! $campaign) {
                $this->creditQuota($request, $quota, $transaction->id, $amount);

                return true;
            }
            CampaignContribution::create([
                'campaign_id' => $campaign->id, 'user_id' => $request->user_id, 'payment_transaction_id' => $transaction->id,
                'contributor_name' => $request->user->name, 'amount' => $amount,
            ]);
            $before = (float) $campaign->collected_amount;
            $campaign->collected_amount = (round($before * 100) + round($amount * 100)) / 100;
            $campaign->save();
            $request->update(['status' => 'pagada']);

            $url = "/campanas/{$campaign->slug}";
            Notification::create(['user_id' => $campaign->user_id, 'url' => $url,
                'message' => "Recibiste $".number_format($amount, 2)." en «{$campaign->title}»."]);
            Notification::create(['user_id' => $request->user_id, 'url' => $url,
                'message' => 'Tu pago de $'.number_format($amount, 2).' quedó confirmado.']);
            if ($before < $campaign->goal_amount && $campaign->collected_amount >= $campaign->goal_amount) {
                Notification::create(['user_id' => $campaign->user_id, 'url' => $url, 'message' => "¡Meta alcanzada en «{$campaign->title}»!"]);
            }

            return true;
        }, 3);
    }

    private function creditQuota(PaymentRequest $request, SavingsContribution $quota, int $transactionId, float $amount): void
    {
        $request->update(['status' => 'pagada']);
        if ($quota->status === 'pagada' || round($amount * 100) < round($quota->amount * 100)) {
            return; // queda la transacción registrada para conciliación
        }
        $quota->update(['status' => 'pagada', 'payment_transaction_id' => $transactionId]);
        $group = $quota->schedule->group;
        $url = "/tandas/{$group->slug}";
        Notification::create(['user_id' => $request->user_id, 'url' => $url,
            'message' => "Tu aportación a la tanda «{$group->name}» quedó confirmada."]);
        if (! $group->contributions()->where('savings_contributions.status', '!=', 'pagada')->exists()) {
            $group->update(['status' => 'terminada']);
            foreach ($group->members as $member) {
                Notification::create(['user_id' => $member->user_id, 'url' => $url, 'message' => "¡La tanda «{$group->name}» se completó!"]);
            }
        }
    }

    /** Verificación Standard Webhooks (https://www.standardwebhooks.com), que Pey usa para firmar. */
    public function validSignature(string $id, string $timestamp, string $signatures, string $body): bool
    {
        $secret = (string) config('pey.webhook_secret');
        if ($secret === '' || $id === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $key = base64_decode(preg_replace('/^whsec_/', '', $secret));
        $expected = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$timestamp.$body", $key, true));
        foreach (explode(' ', $signatures) as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('pey.url'))->withToken(config('pey.key'))->acceptJson()->timeout(20);
    }
}
