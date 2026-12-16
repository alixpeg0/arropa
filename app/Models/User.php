<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'phone', 'password', 'photo_path'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed'];

    public function roles() { return $this->belongsToMany(Role::class); }
    public function profile() { return $this->hasOne(StudentProfile::class); }
    public function campaigns() { return $this->hasMany(Campaign::class); }
    public function alerts() { return $this->hasMany(Notification::class)->latest('id'); }
    /** Estudiantes y personas con una necesidad pueden pedir apoyo y organizar tandas. */
    public function canAsk(): bool { return $this->hasRole('estudiante') || $this->hasRole('persona'); }
    public function hasRole(string $role): bool { return $this->roles->contains('name', $role); }
}
