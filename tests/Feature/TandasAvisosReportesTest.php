<?php

namespace Tests\Feature;

use App\Models\{Notification, PaymentRequest, ReportIssue, Role, SavingsContribution, SavingsGroup, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TandasAvisosReportesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $n = 0;
        Http::preventStrayRequests();
        Http::fake(function ($request) use (&$n) {
            if (str_ends_with($request->url(), '/codi/qr')) {
                return Http::response(['id' => 'QR'.++$n, 'qrImage' => base64_encode('png')], 201);
            }
            $id = basename(parse_url($request->url(), PHP_URL_PATH));

            return Http::response(['items' => [['id' => "TX-$id", 'status' => 'PAID', 'amount' => 100]], 'nextToken' => null]);
        });
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => 'Ana Prueba', 'email' => Str::random(8).'@example.test', 'password' => 'clave-segura-123']);
        $user->roles()->attach(Role::where('name', $role)->first());

        return $user;
    }

    private function group(User $owner): SavingsGroup
    {
        $this->actingAs($owner)->post('/tandas', ['name' => 'Congreso', 'goal_amount' => '200', 'members_count' => 2, 'every_days' => 7,
            'quota_amount' => '100', 'starts_at' => today()->toDateString(), 'rules' => 'Pagar a tiempo', 'accept' => true])->assertSessionHasNoErrors();

        return SavingsGroup::first();
    }

    public function test_tanda_con_consentimiento_calendario_y_pago(): void
    {
        $owner = $this->user('estudiante');
        $friend = $this->user('estudiante');
        $group = $this->group($owner);

        $this->actingAs($friend)->post("/tandas/{$group->slug}/unirme", [])->assertSessionHasErrors('accept');
        $this->post("/tandas/{$group->slug}/unirme", ['accept' => true])->assertSessionHasNoErrors();
        $this->assertSame('activa', $group->fresh()->status);
        $this->assertSame(2, SavingsContribution::count());

        foreach (SavingsContribution::with('member.user')->get() as $quota) {
            $this->actingAs($quota->member->user)->post("/cuotas/{$quota->id}/pagar", ['channel' => 'qr', 'idempotency_key' => (string) Str::uuid()])->assertRedirect();
            $payment = PaymentRequest::latest('id')->first();
            $this->post("/pagos/{$payment->reference}/verificar");
            $this->get("/pagos/{$payment->reference}")->assertOk();
            $this->assertSame('pagada', $quota->fresh()->status);
        }
        $this->assertSame('terminada', $group->fresh()->status);
    }

    public function test_recordatorio_una_sola_vez_y_atraso(): void
    {
        $group = $this->group($this->user('estudiante'));
        $this->actingAs($this->user('estudiante'))->post("/tandas/{$group->slug}/unirme", ['accept' => true]);
        $count = fn () => Notification::where('message', 'like', '%vence pronto%')->count();

        $this->artisan('viajanda:remind')->assertSuccessful();
        $this->artisan('viajanda:remind')->assertSuccessful();
        $this->assertSame(2, $count());

        $this->travel(1)->days();
        $this->artisan('viajanda:remind');
        $this->assertSame(2, SavingsContribution::where('status', 'atrasada')->count());
    }

    public function test_reporte_con_folio_solo_para_admin(): void
    {
        $data = ['type' => 'tandas', 'from' => today()->toDateString(), 'to' => today()->toDateString()];
        $this->group($this->user('estudiante'));
        $this->post('/admin/reportes', $data)->assertForbidden();
        $this->actingAs($this->user('admin'))->post('/admin/reportes', $data)->assertRedirect();
        $issue = ReportIssue::first();
        $this->assertStringStartsWith('AR-REP-03-', $issue->folio);
        $this->get("/admin/reportes/{$issue->folio}")->assertOk()->assertSee('Control de cambios')->assertSee('Congreso');
    }

    public function test_avisos_rechaza_direcciones_ajenas(): void
    {
        $user = $this->user('estudiante');
        $keys = ['p256dh' => 'a', 'auth' => 'b'];
        $this->actingAs($user)->post('/avisos', ['endpoint' => 'https://127.0.0.1/x', 'keys' => $keys])->assertSessionHasErrors('endpoint');
        $this->post('/avisos', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => $keys])->assertSessionHasNoErrors();
    }
}
