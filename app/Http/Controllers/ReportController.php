<?php

namespace App\Http\Controllers;

use App\Models\{Campaign, PaymentTransaction, ReportIssue, SavingsGroup};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Reportes con control documental al estilo ISO 9001. El formato no implica certificación. */
class ReportController
{
    private const TYPES = [
        'finanzas' => ['AR-REP-01', 'Reporte de transacciones confirmadas'],
        'campanas' => ['AR-REP-02', 'Reporte de cumplimiento de campañas'],
        'tandas' => ['AR-REP-03', 'Reporte de cumplimiento de tandas'],
    ];

    public function store(Request $r)
    {
        $data = $r->validate(['type' => 'required|in:finanzas,campanas,tandas', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
        $report = $this->build($data['type'], $data['from'], $data['to']);
        [$code, $title] = self::TYPES[$data['type']];
        $number = ReportIssue::where('type', $data['type'])->count() + 1;
        $payload = $report + ['code' => $code, 'title' => $title, 'author' => $r->user()->name];
        $issue = ReportIssue::create([
            'user_id' => $r->user()->id, 'folio' => sprintf('%s-%s-%04d', $code, now()->year, $number), 'type' => $data['type'],
            'from_date' => $data['from'], 'to_date' => $data['to'], 'payload' => $payload,
            'checksum' => hash('sha256', json_encode($payload)),
        ]);

        return redirect("/admin/reportes/{$issue->folio}");
    }

    public function show(ReportIssue $issue)
    {
        return view('reporte', ['issue' => $issue, 'r' => $issue->payload]);
    }

    private function build(string $type, string $from, string $to): array
    {
        $range = ["$from 00:00:00", "$to 23:59:59"];
        $money = fn ($n) => '$'.number_format($n, 2);
        $initials = fn ($name) => Str::of($name)->explode(' ')->filter()->map(fn ($p) => mb_substr($p, 0, 1).'.')->take(3)->implode(' ');

        if ($type === 'finanzas') {
            $rows = PaymentTransaction::with('request.user', 'request.campaign', 'request.savingsContribution.schedule.group')
                ->whereBetween('created_at', $range)->orderBy('id')->get();

            return [
                'objective' => 'Dejar evidencia de los pagos confirmados por Pey en el periodo, para su conciliación.',
                'scope' => 'Transacciones registradas por consulta a la API de Pey o por webhook firmado. No incluye registros importados.',
                'columns' => ['Fecha', 'Concepto', 'Aportante', 'Transacción Pey', 'Confirmación', 'Importe (MXN)'],
                'rows' => $rows->map(fn ($t) => [$t->created_at->format('Y-m-d H:i'), $t->request->title(), $initials($t->request->user->name),
                    $t->provider_transaction_id, $t->confirmed_by, $money($t->amount)])->all(),
                'indicators' => [['Transacciones confirmadas', $rows->count()], ['Importe total', $money($rows->sum('amount'))],
                    ['Confirmadas por webhook', $rows->where('confirmed_by', 'webhook')->count()]],
            ];
        }
        if ($type === 'campanas') {
            $rows = Campaign::with('user')->whereBetween('created_at', $range)->orderBy('id')->get();

            return [
                'objective' => 'Medir el avance de las campañas frente a su meta.',
                'scope' => 'Campañas creadas en el periodo. Cifras al momento de la emisión; incluyen registros importados.',
                'columns' => ['Campaña', 'Beneficiario', 'Estado', 'Fecha límite', 'Meta', 'Recaudado', 'Avance'],
                'rows' => $rows->map(fn ($c) => [$c->title, $initials($c->user->name), $c->status, $c->ends_at->format('Y-m-d'),
                    $money($c->goal_amount), $money($c->collected_amount), $c->percent().' %'])->all(),
                'indicators' => [['Campañas', $rows->count()], ['Metas alcanzadas', $rows->filter(fn ($c) => $c->percent() >= 100)->count()],
                    ['Avance promedio', (int) round($rows->avg(fn ($c) => $c->percent()) ?? 0).' %']],
            ];
        }
        $groups = SavingsGroup::with('members', 'contributions')->whereBetween('created_at', $range)->orderBy('id')->get();
        $all = $groups->flatMap->contributions;

        return [
            'objective' => 'Controlar el cumplimiento de las cuotas acordadas en cada tanda.',
            'scope' => 'Tandas creadas en el periodo, con el estado de sus cuotas al momento de la emisión.',
            'columns' => ['Tanda', 'Estado', 'Participantes', 'Cuota', 'Pagadas', 'Atrasadas', 'Pendientes'],
            'rows' => $groups->map(fn ($g) => [$g->name, $g->status, $g->members->count().' de '.$g->members_count, $money($g->quota_amount),
                $g->contributions->where('status', 'pagada')->count(), $g->contributions->where('status', 'atrasada')->count(),
                $g->contributions->where('status', 'pendiente')->count()])->all(),
            'indicators' => [['Tandas', $groups->count()], ['Cuotas atrasadas (no conformidades)', $all->where('status', 'atrasada')->count()],
                ['Cumplimiento', ($all->count() ? (int) round($all->where('status', 'pagada')->count() * 100 / $all->count()) : 0).' %']],
        ];
    }
}
