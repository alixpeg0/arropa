<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime'];

    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function transactions() { return $this->hasMany(PaymentTransaction::class); }
    public function savingsContribution() { return $this->belongsTo(SavingsContribution::class); }

    public function title(): string
    {
        return $this->campaign?->title ?? 'Tanda '.$this->savingsContribution->schedule->group->name;
    }

    public function path(): string
    {
        return $this->campaign ? "/campanas/{$this->campaign->slug}" : "/tandas/{$this->savingsContribution->schedule->group->slug}";
    }

    public function beneficiary(): string
    {
        return $this->campaign?->user->name ?? $this->savingsContribution->schedule->group->name;
    }
}
