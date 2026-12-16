<?php

namespace Tests\Feature;

use App\Models\{Campaign, CampaignCategory, CampaignContribution, PaymentRequest, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Http, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class MvpFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $providerStatus = 'PENDING';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Storage::fake('local');
        Storage::fake('uploads');
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/codi/qr')) {
                return Http::response(['id' => 'QR1', 'qrString' => 'x', 'qrImage' => base64_encode('png')], 201);
            }

            return Http::response(['items' => [['id' => 'TX1', 'status' => $this->providerStatus, 'amount' => 250, 'datePaid' => time()]], 'nextToken' => null]);
        });
    }

    private function register(string $role, string $email): User
    {
        $this->post('/registro', ['role' => $role, 'name' => 'Persona Prueba', 'email' => $email, 'phone' => '5512345678',
            'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123',
            'institution' => 'Instituto', 'origin_city' => 'Oaxaca', 'study_city' => 'Coatzacoalcos'])->assertRedirect('/panel');
        $user = User::where('email', $email)->first();
        $this->post('/salir');

        return $user;
    }

    private function activeCampaign(User $student): Campaign
    {
        return Campaign::create(['user_id' => $student->id, 'campaign_category_id' => CampaignCategory::first()->id,
            'slug' => (string) Str::uuid(), 'title' => 'Renta', 'description' => 'd', 'goal_amount' => 250,
            'starts_at' => today(), 'ends_at' => today()->addMonth(), 'status' => 'activa']);
    }

    private function pay(Campaign $campaign, User $user, ?string $key = null): PaymentRequest
    {
        $this->actingAs($user)->post("/campanas/{$campaign->slug}/aportar",
            ['amount' => '250', 'channel' => 'qr', 'idempotency_key' => $key ?? (string) Str::uuid()])->assertRedirect();

        return PaymentRequest::latest('id')->first();
    }

    public function test_flujo_completo_del_mvp(): void
    {
        $student = $this->register('estudiante', 'estudiante@example.test');
        $donor = $this->register('colaborador', 'apoyo@example.test');

        $this->actingAs($student)->post('/campanas', ['title' => 'Renta de enero', 'description' => 'Apoyo',
            'campaign_category_id' => CampaignCategory::first()->id, 'goal_amount' => '250', 'min_amount' => '10',
            'starts_at' => today()->toDateString(), 'ends_at' => today()->addMonth()->toDateString(),
            'document' => UploadedFile::fake()->create('constancia.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $campaign = Campaign::first();
        $this->assertSame('pendiente', $campaign->status);

        $admin = User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'clave-segura-123']);
        $admin->roles()->attach(Role::where('name', 'admin')->first());
        $this->actingAs($admin)->post("/admin/campanas/{$campaign->slug}", ['status' => 'activa']);
        $this->get('/campanas')->assertOk()->assertSee('Renta de enero');

        $payment = $this->pay($campaign, $donor);
        $this->assertSame('pendiente', $payment->status);
        $this->assertSame('QR1', $payment->provider_id);

        // Sin confirmación de Pey no se acredita nada.
        $this->post("/pagos/{$payment->reference}/verificar");
        $this->assertEquals(0, $campaign->fresh()->collected_amount);

        $this->providerStatus = 'PAID';
        $this->post("/pagos/{$payment->reference}/verificar");
        $this->post("/pagos/{$payment->reference}/verificar");
        $this->assertEquals(250, $campaign->fresh()->collected_amount);
        $this->assertSame(1, CampaignContribution::count());
        $this->assertSame('pagada', $payment->fresh()->status);
        $this->assertSame(1, $student->alerts()->where('message', 'like', '%Meta alcanzada%')->count());
    }

    public function test_doble_envio_no_duplica_el_cobro(): void
    {
        $campaign = $this->activeCampaign($this->register('estudiante', 'e@example.test'));
        $donor = $this->register('colaborador', 'c@example.test');
        $key = (string) Str::uuid();
        $this->pay($campaign, $donor, $key);
        $this->pay($campaign, $donor, $key);
        $this->assertSame(1, PaymentRequest::count());
        Http::assertSentCount(1);
    }

    public function test_webhook_exige_firma_y_no_acredita_dos_veces(): void
    {
        $campaign = $this->activeCampaign($this->register('estudiante', 'e@example.test'));
        $this->pay($campaign, $this->register('colaborador', 'c@example.test'));
        $body = json_encode(['type' => 'codi.qr.payment_received', 'codiQrId' => 'QR1', 'transactionId' => 'TX9', 'amount' => 250, 'datePaid' => time()]);
        $send = function (string $id, string $signature) use ($body) {
            return $this->call('POST', '/webhooks/pey', [], [], [], ['CONTENT_TYPE' => 'application/json',
                'HTTP_WEBHOOK_ID' => $id, 'HTTP_WEBHOOK_TIMESTAMP' => (string) time(), 'HTTP_WEBHOOK_SIGNATURE' => $signature], $body);
        };
        $sign = fn (string $id) => 'v1,'.base64_encode(hash_hmac('sha256', "$id.".time().".$body", 'secreto-de-prueba', true));

        $send('msg_1', 'v1,falsa')->assertStatus(401);
        $this->assertEquals(0, $campaign->fresh()->collected_amount);
        $send('msg_1', $sign('msg_1'))->assertOk();
        $send('msg_1', $sign('msg_1'))->assertOk();
        $send('msg_2', $sign('msg_2'))->assertOk();
        $this->assertEquals(250, $campaign->fresh()->collected_amount);
    }

    public function test_toda_campana_tiene_imagen_y_solo_su_dueno_la_cambia(): void
    {
        $student = $this->register('estudiante', 'e@example.test');
        $campaign = $this->activeCampaign($student);
        $card = \App\Http\Controllers\CampaignController::card($campaign);
        $this->assertStringStartsWith('/img/cat-', $card['cover']);
        $this->assertFileExists(public_path($card['cover']));

        $image = fn () => UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->actingAs($this->register('colaborador', 'c@example.test'))->post("/campanas/{$campaign->slug}/portada", ['cover' => $image()])->assertForbidden();
        $this->actingAs($student)->post("/campanas/{$campaign->slug}/portada", ['cover' => $image()])->assertSessionHasNoErrors();
        Storage::disk('uploads')->assertExists($campaign->fresh()->cover_path);
    }

    public function test_permisos(): void
    {
        $student = $this->register('estudiante', 'e@example.test');
        $campaign = $this->activeCampaign($student);
        $donor = $this->register('colaborador', 'c@example.test');
        $payment = $this->pay($campaign, $donor);

        $this->actingAs($student)->get("/pagos/{$payment->reference}")->assertForbidden();
        $this->actingAs($donor)->get('/admin')->assertForbidden();
        $this->actingAs($donor)->get('/campanas/crear')->assertForbidden();
        $this->post('/salir');
        $this->get('/panel')->assertRedirect('/entrar');
    }
}
