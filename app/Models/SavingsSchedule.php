<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsSchedule extends Model
{
    protected $guarded = [];
    protected $casts = ['due_at' => 'date'];

    public function group() { return $this->belongsTo(SavingsGroup::class, 'savings_group_id'); }
    public function contributions() { return $this->hasMany(SavingsContribution::class); }
}
