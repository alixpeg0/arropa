<?php

namespace App\Http\Controllers;

use App\Models\{Document, Institution, Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AuthController
{
    public function register(Request $r)
    {
        $data = $r->validate([
            'role' => 'required|in:estudiante,persona,colaborador',
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users',
            'phone' => ['required', 'regex:/^[0-9]{10}$/'],
            'password' => ['required', 'confirmed', Password::min(10)],
            'institution' => 'required_if:role,estudiante|nullable|string|max:150',
            'enrollment' => 'nullable|string|max:40',
            'origin_city' => 'required_if:role,estudiante|nullable|string|max:80',
            'study_city' => 'required_if:role,estudiante|nullable|string|max:80',
            'photo' => 'nullable|image|max:2048',
        ]);
        $user = DB::transaction(function () use ($r, $data) {
            $user = User::create(collect($data)->only('name', 'email', 'phone', 'password')->all()
                + ['photo_path' => $r->file('photo')?->store('fotos', 'uploads')]);
            $user->roles()->attach(Role::firstOrCreate(['name' => $data['role']]));
            if ($data['role'] === 'estudiante') {
                $user->profile()->create([
                    'institution_id' => Institution::firstOrCreate(['name' => $data['institution']])->id,
                    'enrollment' => $data['enrollment'] ?? null,
                    'origin_city' => $data['origin_city'], 'study_city' => $data['study_city'],
                ]);
            }

            return $user;
        });
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/panel')->with('ok', 'Cuenta creada.');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => 'Correo o contraseña incorrectos.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/panel');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function profile(Request $r)
    {
        $user = $r->user()->load('profile.institution');

        return Inertia::render('Profile', [
            'profile' => $user->profile,
            'documents' => Document::where('user_id', $user->id)->whereNull('campaign_id')->latest('id')->get(['id', 'original_name']),
        ]);
    }

    public function updateProfile(Request $r)
    {
        $data = $r->validate([
            'phone' => ['required', 'regex:/^[0-9]{10}$/'],
            'study_city' => 'nullable|string|max:80',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);
        $user = $r->user();
        $user->update(['phone' => $data['phone']]);
        if (! empty($data['study_city'])) {
            $user->profile?->update(['study_city' => $data['study_city']]);
        }
        if ($file = $r->file('document')) {
            Document::create(['user_id' => $user->id, 'kind' => 'academico',
                'path' => $file->store('documentos'), 'original_name' => $file->getClientOriginalName()]);
        }

        return back()->with('ok', 'Perfil actualizado.');
    }
}
