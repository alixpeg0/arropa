<?php

namespace App\Http\Controllers;

use App\Models\{Campaign, PaymentRequest, PaymentWebhook};
use App\Services\PeyPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PaymentController
{
    public function store(Request $r, Campaign $campaign, PeyPaymentService $pey)
    {
        abort_unless($pey->enabled(), 503);
        abort_unless($campaign->isOpen(), 409, 'La campaña no recibe aportaciones.');
        $data = $r->validate([
            'amount' => "required|numeric|decimal:0,2|min:{$campaign->min_amount}|max:1000000",
            'channel' => 'required|in:qr,push',
            'phone' => ['required_if:channel,push', 'nullable', 'regex:/^[0-9]{10}$/'],
            'idempotency_key' => 'required|uuid',
        ]);
        // El mismo formulario enviado dos veces no genera dos cobros.
        $payment = PaymentRequest::firstOrCreate(['idempotency_key' => $data['idempotency_key']], [
            'reference' => (string) Str::uuid(), 'user_id' => $r->user()->id, 'campaign_id' => $campaign->id,
            'amount' => $data['amount'], 'channel' => $data['channel'],
        ]);
        abort_unless((int) $payment->user_id === $r->user()->id, 403);
        if ($payment->wasRecentlyCreated) {
            try {
                $pey->send($payment, $data['phone'] ?? null);
            } catch (\Throwable) {
                return back()->withErrors(['amount' => 'Pey no pudo crear el cobro. No se hizo ningún cargo; intenta más tarde.']);
            }
        }

        return redirect("/pagos/{$payment->reference}");
    }

    public function show(Request $r, PaymentRequest $payment)
    {
        $this->authorizePayment($r, $payment);

        return Inertia::render('Payment', ['payment' => [
            'reference' => $payment->reference, 'status' => $payment->status, 'channel' => $payment->channel,
            'amount' => (float) $payment->amount, 'campaign' => $payment->title(),
            'back' => $payment->path(), 'student' => $payment->beneficiary(),
            'qr' => $payment->status === 'pendiente' ? $payment->qr_image : null,
            'expires' => $payment->expires_at?->format('H:i'),
        ]]);
    }

    public function verify(Request $r, PaymentRequest $payment, PeyPaymentService $pey)
    {
        $this->authorizePayment($r, $payment);
        try {
            $pey->reconcile($payment);
        } catch (\Throwable $e) {
            Log::warning('Pey: consulta fallida', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

            return back()->withErrors(['payment' => 'No se pudo consultar a Pey. Intenta de nuevo.']);
        }

        return back();
    }

    public function webhook(Request $r, PeyPaymentService $pey)
    {
        $id = (string) $r->header('webhook-id');
        if (! $pey->validSignature($id, (string) $r->header('webhook-timestamp'), (string) $r->header('webhook-signature'), $r->getContent())) {
            Log::warning('Pey: webhook con firma inválida');

            return response()->json(['error' => 'firma inválida'], 401);
        }
        $event = $r->json()->all();
        $hook = PaymentWebhook::firstOrCreate(['webhook_id' => $id], ['type' => (string) ($event['type'] ?? ''), 'payload' => $event]);
        if ($hook->processed_at) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
        $providerId = match ($hook->type) {
            'codi.qr.payment_received' => $event['codiQrId'] ?? null,
            'codi.pn.payment_received' => $event['transactionId'] ?? null,
            default => null,
        };
        $payment = $providerId ? PaymentRequest::where('provider_id', $providerId)->first() : null;
        if ($payment && isset($event['transactionId'], $event['amount'])) {
            $pey->credit($payment, $event['transactionId'], (float) $event['amount'], $event['datePaid'] ?? null, 'webhook');
            $hook->update(['processed_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    private function authorizePayment(Request $r, PaymentRequest $payment): void
    {
        abort_unless((int) $payment->user_id === $r->user()->id || $r->user()->hasRole('admin'), 403);
    }
}
