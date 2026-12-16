<?php

namespace App\Http\Controllers;

use App\Models\{Campaign, Document, Notification, PaymentTransaction, PaymentWebhook, StudentProfile};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AdminController
{
    public function index()
    {
        $docs = fn ($query) => $query->get(['id', 'original_name']);

        return Inertia::render('Admin', [
            'stats' => CampaignController::stats(),
            'campaigns' => Campaign::with('user', 'category')->orderByRaw("status='pendiente' desc")->latest('id')->limit(50)->get()
                ->map(fn ($c) => CampaignController::card($c) + ['account' => $c->pey_bank_account_id,
                    'documents' => $docs(Document::where('campaign_id', $c->id))]),
            'students' => StudentProfile::with('user', 'institution')->where('verification', 'pendiente')->get()->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->user->name, 'institution' => $p->institution->name, 'enrollment' => $p->enrollment,
                'documents' => $docs(Document::where('user_id', $p->user_id)->whereNull('campaign_id')),
            ]),
            'transactions' => PaymentTransaction::with('request.campaign', 'request.savingsContribution.schedule.group')->latest('id')->limit(30)->get()->map(fn ($t) => [
                'id' => $t->provider_transaction_id, 'amount' => (float) $t->amount, 'via' => $t->confirmed_by,
                'campaign' => $t->request->title(), 'date' => $t->created_at->format('d/m/Y H:i'),
            ]),
            'webhooks' => PaymentWebhook::count(),
        ]);
    }

    public function campaign(Request $r, Campaign $campaign)
    {
        $data = $r->validate(['status' => 'required|in:activa,rechazada,cerrada', 'account' => 'nullable|string|max:40']);
        $campaign->update(['status' => $data['status'], 'pey_bank_account_id' => $data['account'] ?? null]);
        Notification::create(['user_id' => $campaign->user_id, 'url' => "/campanas/{$campaign->slug}",
            'message' => "Tu campaña «{$campaign->title}» ahora está {$data['status']}."]);

        return back()->with('ok', 'Campaña actualizada.');
    }

    public function student(Request $r, StudentProfile $profile)
    {
        $profile->update($r->validate(['verification' => 'required|in:verificado,rechazado']));
        Notification::create(['user_id' => $profile->user_id, 'url' => '/perfil',
            'message' => "Tu perfil fue {$profile->verification}."]);

        return back()->with('ok', 'Perfil actualizado.');
    }

    public function document(Document $document)
    {
        return Storage::download($document->path, $document->original_name);
    }
}
