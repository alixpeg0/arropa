<?php

namespace App\Http\Controllers;

use App\Models\{Campaign, CampaignCategory, CampaignContribution, Document, PaymentRequest, User};
use App\Services\PeyPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CampaignController
{
    /** Datos públicos de una campaña: nunca correo, teléfono ni documentos. */
    public static function card(Campaign $c): array
    {
        // Orden: portada propia, foto del destino (solo viajes) y, si no, foto ilustrativa de la categoría.
        $destination = in_array($c->category->name, ['Transporte', 'Intercambios estudiantiles'])
            ? collect(['san-cristobal' => 'san cristobal', 'huatulco' => 'huatulco', 'tulum' => 'tulum', 'chichen' => 'chichen', 'oaxaca' => 'oaxaca'])
                ->search(fn ($name) => Str::of($c->title)->ascii()->lower()->contains($name))
            : false;
        $photo = $destination ?: 'cat-'.([
            'Alimentación' => 'comida', 'Hospedaje' => 'hogar', 'Renta' => 'hogar', 'Gastos familiares' => 'hogar',
            'Salud' => 'salud', 'Material educativo' => 'estudios', 'Inscripciones' => 'estudios', 'Congresos académicos' => 'congreso',
            'Competencias' => 'deporte', 'Transporte' => 'transporte', 'Intercambios estudiantiles' => 'transporte',
            'Servicios básicos' => 'servicios',
        ][$c->category->name] ?? 'apoyo');

        return [
            'slug' => $c->slug, 'title' => $c->title, 'status' => $c->status,
            'category' => $c->category->name, 'student' => $c->user->name,
            'goal' => (float) $c->goal_amount, 'collected' => (float) $c->collected_amount, 'percent' => $c->percent(),
            'ends' => $c->ends_at->format('d/m/Y'), 'open' => $c->isOpen(),
            'cover' => $c->cover_path ? "/uploads/{$c->cover_path}" : "/img/$photo.jpg",
            'credit' => $c->cover_path ? null : config("fotos.$photo"),
        ];
    }

    // Los viajes originales de demostración también existen en instalaciones locales.
    private static function realCampaigns()
    {
        return Campaign::whereNotIn('slug', DB::table('trip_examples')->select('original'));
    }

    private function tripExamples(array $filters = []): array
    {
        if (!empty($filters['category']) && !CampaignCategory::whereKey($filters['category'])->where('name', 'Transporte')->exists()) {
            return [];
        }
        $needle = Str::lower(Str::ascii(trim($filters['q'] ?? '')));
        return DB::table('trip_examples')->pluck('example')
            ->map(function ($json) {
                $trip = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                $trip['credit'] = config('fotos.'.$trip['slug']);
                return $trip;
            })
            ->filter(fn ($trip) => str_contains(Str::lower(Str::ascii($trip['title'].' '.$trip['purpose'].' '.$trip['category'])), $needle))
            ->sortBy('ends')->values()->all();
    }

    public static function stats(): array
    {
        $active = self::realCampaigns()->where('status', 'activa')->get();

        return [
            'students' => User::whereHas('roles', fn ($q) => $q->where('name', 'estudiante'))->count(),
            'active' => $active->count(),
            'collected' => (float) self::realCampaigns()->sum('collected_amount'),
            'contributions' => CampaignContribution::whereIn('campaign_id', self::realCampaigns()->select('id'))->count(),
            'successful' => self::realCampaigns()->whereColumn('collected_amount', '>=', 'goal_amount')->count(),
            'average' => (int) round($active->avg(fn ($c) => $c->percent()) ?? 0),
        ];
    }

    public function landing()
    {
        return Inertia::render('Landing', [
            'campaigns' => self::realCampaigns()->with('user', 'category')->where('status', 'activa')->latest('id')->limit(3)->get()->map(self::card(...)),
            'stats' => self::stats(),
            'trips' => $this->tripExamples(),
        ]);
    }

    public function index(Request $r)
    {
        $filters = $r->validate(['q' => 'nullable|string|max:80', 'category' => 'nullable|integer']);
        $campaigns = self::realCampaigns()->with('user', 'category')->where('status', 'activa')
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('title', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('campaign_category_id', $id))
            ->orderBy('ends_at')->get()->map(self::card(...));

        return Inertia::render('Campaigns/Index', [
            'trips' => $this->tripExamples($filters),
            'selectedTrip' => $r->string('viaje')->toString(),
            'campaigns' => $campaigns, 'filters' => (object) $filters, 'photos' => config('fotos'),
            'categories' => CampaignCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $r, Campaign $campaign, PeyPaymentService $pey)
    {
        $mine = $r->user() && ($r->user()->id === $campaign->user_id || $r->user()->hasRole('admin'));
        abort_unless(in_array($campaign->status, ['activa', 'cerrada']) || $mine, 404);
        $initials = fn ($name) => Str::of($name)->explode(' ')->filter()->map(fn ($part) => mb_substr($part, 0, 1).'.')->take(2)->implode(' ');

        return Inertia::render('Campaigns/Show', [
            'campaign' => self::card($campaign) + [
                'description' => $campaign->description, 'min' => (float) $campaign->min_amount,
                'starts' => $campaign->starts_at->format('d/m/Y'), 'count' => $campaign->contributions()->count(),
            ],
            // Transparencia pública: iniciales, importe y fecha.
            'contributions' => $campaign->contributions()->latest('id')->limit(20)->get()->map(fn ($x) => [
                'who' => $initials($x->contributor_name), 'amount' => (float) $x->amount,
                'date' => $x->created_at->format('d/m/Y'), 'source' => $x->source,
            ]),
            'canPay' => $pey->enabled(),
            'canEdit' => (bool) $mine,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function create(Request $r)
    {
        abort_unless($r->user()->canAsk(), 403);

        return Inertia::render('Campaigns/Create', ['categories' => CampaignCategory::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->canAsk(), 403);
        $data = $r->validate([
            'title' => 'required|string|max:120', 'description' => 'required|string|max:3000',
            'campaign_category_id' => 'required|exists:campaign_categories,id',
            'goal_amount' => 'required|numeric|decimal:0,2|min:1|max:9999999',
            'min_amount' => 'required|numeric|decimal:0,2|min:0.01|lte:goal_amount',
            'starts_at' => 'required|date|after_or_equal:today',
            'ends_at' => 'required|date|after:starts_at',
            'cover' => 'nullable|image|max:3072',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);
        $campaign = Campaign::create(collect($data)->except('cover', 'document')->all() + [
            'user_id' => $r->user()->id, 'slug' => (string) Str::uuid(),
            'cover_path' => $r->file('cover')?->store('portadas', 'uploads'),
        ]);
        Document::create(['user_id' => $r->user()->id, 'campaign_id' => $campaign->id, 'kind' => 'justificacion',
            'path' => $r->file('document')->store('documentos'), 'original_name' => $r->file('document')->getClientOriginalName()]);

        return redirect("/campanas/{$campaign->slug}")->with('ok', 'Campaña enviada. Se publicará cuando la autorice un administrador.');
    }

    /** Quien organiza (o un administrador) puede poner o cambiar la imagen. */
    public function cover(Request $r, Campaign $campaign)
    {
        abort_unless((int) $campaign->user_id === $r->user()->id || $r->user()->hasRole('admin'), 403);
        $r->validate(['cover' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $old = $campaign->cover_path;
        $campaign->update(['cover_path' => $r->file('cover')->store('portadas', 'uploads')]);
        if ($old) {
            Storage::disk('uploads')->delete($old);
        }

        return back()->with('ok', 'Imagen actualizada.');
    }

    public function dashboard(Request $r)
    {
        $user = $r->user();
        $mine = $user->campaigns()->with('user', 'category')->latest('id')->get();

        return Inertia::render('Dashboard', [
            'summary' => [
                'collected' => (float) $mine->sum('collected_amount'), 'goal' => (float) $mine->sum('goal_amount'),
                'collaborators' => CampaignContribution::whereIn('campaign_id', $mine->pluck('id'))->distinct()->count('contributor_name'),
                'active' => $mine->where('status', 'activa')->count(),
            ],
            'campaigns' => $mine->map(self::card(...))->values(),
            'payments' => PaymentRequest::with('campaign', 'savingsContribution.schedule.group')->where('user_id', $user->id)->latest('id')->limit(30)->get()->map(fn ($p) => [
                'reference' => $p->reference, 'campaign' => $p->title(), 'amount' => (float) $p->amount,
                'status' => $p->status, 'channel' => $p->channel, 'date' => $p->created_at->format('d/m/Y H:i'),
            ]),
            'alerts' => $user->alerts()->limit(8)->get(['id', 'message', 'url']),
        ]);
    }
}
