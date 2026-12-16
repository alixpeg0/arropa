<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsGroup extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_at' => 'date'];

    public function owner() { return $this->belongsTo(User::class, 'user_id'); }
    public function members() { return $this->hasMany(SavingsGroupMember::class); }
    public function schedules() { return $this->hasMany(SavingsSchedule::class)->orderBy('round'); }
    public function contributions() { return $this->hasManyThrough(SavingsContribution::class, SavingsSchedule::class); }
}
