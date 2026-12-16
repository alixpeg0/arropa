<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsContribution extends Model
{
    protected $guarded = [];
    public function schedule() { return $this->belongsTo(SavingsSchedule::class, 'savings_schedule_id'); }
    public function member() { return $this->belongsTo(SavingsGroupMember::class, 'savings_group_member_id'); }
}
