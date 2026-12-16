<?php

namespace App\Http\Controllers;

use App\Models\{Notification, PaymentRequest, SavingsContribution, SavingsGroup};
use App\Services\PeyPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Tandas: ahorro en grupo por cuotas. Sin rendimientos ni ganancias. */
class SavingsController
{
    public function index(Request $r)
    {
        $id = $r->user()->id;

        return Inertia::render('Tandas/Index', [
            'groups' => SavingsGroup::whereHas('members', fn ($q) => $q->where('user_id', $id))->withCount('members')->latest('id')->get()
                ->map(fn ($g) => $g->only('slug', 'name', 'status', 'members_count', 'quota_amount', 'every_days')),
        ]);
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->canAsk(), 403);
        $data = $r->validate([
            'name' => 'required|string|max:120', 'goal_amount' => 'required|numeric|decimal:0,2|min:1|max:9999999',
            'members_count' => 'required|integer|min:2|max:50', 'every_days' => 'required|in:7,15,30',
            'quota_amount' => 'required|numeric|decimal:0,2|min:0.01|max:1000000', 'starts_at' => 'required|date|after_or_equal:today',
            'rules' => 'required|string|max:2000', 'accept' => 'accepted',
        ]);
        if ($this->rounds($data['goal_amount'], $data['quota_amount'], $data['members_count']) > 104) {
            return back()->withErrors(['quota_amount' => 'Con esa cuota serían más de 104 rondas. Súbela.']);
        }
        $group = DB::transaction(function () use ($r, $data) {
            $group = SavingsGroup::create(collect($data)->except('accept')->all() + ['user_id' => $r->user()->id, 'slug' => (string) Str::uuid()]);
            $group->members()->create(['user_id' => $r->user()->id, 'consented_at' => now()]);

            return $group;
        });

        return redirect("/tandas/{$group->slug}")->with('ok', 'Tanda creada. Comparte su enlace para invitar.');
    }

    private function rounds($goal, $quota, int $members): int
    {
        return (int) ceil(round($goal * 100) / (round($quota * 100) * $members));
    }

    public function show(Request $r, SavingsGroup $group)
    {
        $group->load('members.user', 'schedules.contributions');
        $me = $group->members->firstWhere('user_id', $r->user()->id);
        $member = (bool) $me || $r->user()->hasRole('admin');
        $names = $group->members->mapWithKeys(fn ($m) => [$m->id => $member ? $m->user->name : mb_substr($m->user->name, 0, 1).'.']);
        $all = $group->schedules->flatMap->contributions;

        return Inertia::render('Tandas/Show', [
            'group' => [
                'slug' => $group->slug, 'name' => $group->name, 'status' => $group->status, 'rules' => $group->rules,
                'goal' => (float) $group->goal_amount, 'quota' => (float) $group->quota_amount, 'every' => $group->every_days,
                'places' => $group->members_count, 'starts' => $group->starts_at->format('d/m/Y'),
                'rounds' => $this->rounds($group->goal_amount, $group->quota_amount, $group->members_count),
                'paid' => (float) $all->where('status', 'pagada')->sum('amount'),
                'compliance' => $all->count() ? (int) round($all->where('status', 'pagada')->count() * 100 / $all->count()) : 0,
            ],
            'members' => $names->values(),
            'joined' => (bool) $me, 'owner' => (int) $group->user_id === $r->user()->id,
            'schedule' => $member ? $group->schedules->map(fn ($s) => [
                'round' => $s->round, 'due' => $s->due_at->format('d/m/Y'),
                'quotas' => $s->contributions->map(fn ($c) => ['id' => $c->id, 'who' => $names[$c->savings_group_member_id],
                    'status' => $c->status, 'mine' => $me && (int) $c->savings_group_member_id === $me->id]),
            ]) : [],
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function join(Request $r, SavingsGroup $group)
    {
        abort_unless($r->user()->canAsk(), 403);
        $r->validate(['accept' => 'accepted']);
        DB::transaction(function () use ($r, $group) {
            $group = SavingsGroup::lockForUpdate()->findOrFail($group->id);
            abort_unless($group->status === 'abierta', 409, 'La tanda ya no admite participantes.');
            if ($group->members()->where('user_id', $r->user()->id)->exists()) {
                return;
            }
            $group->members()->create(['user_id' => $r->user()->id, 'consented_at' => now()]);
            Notification::create(['user_id' => $group->user_id, 'url' => "/tandas/{$group->slug}",
                'message' => "{$r->user()->name} se unió a la tanda «{$group->name}»."]);
            if ($group->members()->count() >= $group->members_count) {
                $this->activate($group);
            }
        });

        return back()->with('ok', 'Te uniste a la tanda.');
    }

    /** Con el grupo completo se genera el calendario. */
    private function activate(SavingsGroup $group): void
    {
        $first = $group->starts_at->isPast() ? today() : $group->starts_at;
        $members = $group->members()->get();
        for ($round = 1; $round <= $this->rounds($group->goal_amount, $group->quota_amount, $group->members_count); $round++) {
            $schedule = $group->schedules()->create(['round' => $round, 'due_at' => $first->copy()->addDays($group->every_days * ($round - 1))]);
            foreach ($members as $member) {
                $schedule->contributions()->create(['savings_group_member_id' => $member->id, 'amount' => $group->quota_amount]);
            }
        }
        $group->update(['status' => 'activa']);
        foreach ($members as $member) {
            Notification::create(['user_id' => $member->user_id, 'url' => "/tandas/{$group->slug}",
                'message' => "La tanda «{$group->name}» ya está completa. Revisa tu calendario."]);
        }
    }

    /** Salir o cancelar solo antes de que la tanda inicie. */
    public function leave(Request $r, SavingsGroup $group)
    {
        abort_unless($group->status === 'abierta', 409);
        if ((int) $group->user_id === $r->user()->id) {
            $group->update(['status' => 'cancelada']);
        } else {
            $group->members()->where('user_id', $r->user()->id)->delete();
        }

        return redirect('/tandas')->with('ok', 'Listo.');
    }

    public function pay(Request $r, SavingsContribution $quota, PeyPaymentService $pey)
    {
        abort_unless($pey->enabled(), 503);
        abort_unless((int) $quota->member->user_id === $r->user()->id, 403);
        abort_unless($quota->status !== 'pagada' && $quota->schedule->group->status === 'activa', 409);
        $data = $r->validate(['channel' => 'required|in:qr,push', 'idempotency_key' => 'required|uuid',
            'phone' => ['required_if:channel,push', 'nullable', 'regex:/^[0-9]{10}$/']]);
        // Si ya hay un cobro vigente para esta cuota, se reutiliza para no pagar dos veces.
        $open = PaymentRequest::where('savings_contribution_id', $quota->id)->where('status', 'pendiente')->where('expires_at', '>', now())->first();
        if ($open) {
            return redirect("/pagos/{$open->reference}");
        }
        $payment = PaymentRequest::firstOrCreate(['idempotency_key' => $data['idempotency_key']], [
            'reference' => (string) Str::uuid(), 'user_id' => $r->user()->id, 'savings_contribution_id' => $quota->id,
            'amount' => $quota->amount, 'channel' => $data['channel'],
        ]);
        abort_unless((int) $payment->user_id === $r->user()->id, 403);
        if ($payment->wasRecentlyCreated) {
            try {
                $pey->send($payment, $data['phone'] ?? null);
            } catch (\Throwable) {
                return back()->withErrors(['amount' => 'Pey no pudo crear el cobro. No se hizo ningún cargo.']);
            }
        }

        return redirect("/pagos/{$payment->reference}");
    }
}
