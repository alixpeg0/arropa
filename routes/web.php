<?php

use App\Http\Controllers\{AdminController, AuthController, CampaignController, PaymentController, PushController, ReportController, SavingsController};
use App\Models\{Campaign, Document, PaymentRequest, StudentProfile};
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::bind('campaign', fn ($slug) => Campaign::where('slug', $slug)->firstOrFail());
Route::bind('payment', fn ($reference) => PaymentRequest::where('reference', $reference)->firstOrFail());
Route::model('profile', StudentProfile::class);
Route::model('document', Document::class);

Route::bind('group', fn ($slug) => App\Models\SavingsGroup::where('slug', $slug)->firstOrFail());
Route::bind('quota', fn ($id) => App\Models\SavingsContribution::findOrFail($id));
Route::bind('issue', fn ($folio) => App\Models\ReportIssue::where('folio', $folio)->firstOrFail());

Route::get('/', [CampaignController::class, 'landing']);
Route::get('/campanas', [CampaignController::class, 'index']);
Route::post('/webhooks/pey', [PaymentController::class, 'webhook'])->middleware('throttle:120,1');

Route::middleware('guest')->group(function () {
    Route::get('/registro', fn () => Inertia::render('Auth/Register'));
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/entrar', fn () => Inertia::render('Auth/Login'))->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'logout']);
    Route::get('/panel', [CampaignController::class, 'dashboard']);
    Route::get('/perfil', [AuthController::class, 'profile']);
    Route::post('/perfil', [AuthController::class, 'updateProfile']);
    Route::get('/campanas/crear', [CampaignController::class, 'create']);
    Route::post('/campanas', [CampaignController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/campanas/{campaign}/portada', [CampaignController::class, 'cover'])->middleware('throttle:10,1');
    Route::post('/campanas/{campaign}/aportar', [PaymentController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/pagos/{payment}', [PaymentController::class, 'show']);
    Route::post('/pagos/{payment}/verificar', [PaymentController::class, 'verify'])->middleware('throttle:30,1');

    Route::get('/tandas', [SavingsController::class, 'index']);
    Route::post('/tandas', [SavingsController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/tandas/{group}', [SavingsController::class, 'show']);
    Route::post('/tandas/{group}/unirme', [SavingsController::class, 'join']);
    Route::post('/tandas/{group}/salir', [SavingsController::class, 'leave']);
    Route::post('/cuotas/{quota}/pagar', [SavingsController::class, 'pay'])->middleware('throttle:6,1');
    Route::post('/avisos', [PushController::class, 'store'])->middleware('throttle:10,1');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/reportes', [ReportController::class, 'store']);
        Route::get('/reportes/{issue}', [ReportController::class, 'show']);
        Route::post('/campanas/{campaign}', [AdminController::class, 'campaign']);
        Route::post('/estudiantes/{profile}', [AdminController::class, 'student']);
        Route::get('/documentos/{document}', [AdminController::class, 'document']);
    });
});

Route::get('/campanas/{campaign}', [CampaignController::class, 'show']);
// Enlaces de la app anterior.
Route::redirect('/login', '/entrar');
Route::get('/viaje/{token}', fn (string $token) => redirect("/campanas/$token"));
