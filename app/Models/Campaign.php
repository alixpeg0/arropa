<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $guarded = [];

    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(CampaignCategory::class, 'campaign_category_id');
    }

    public function contributions()
    {
        return $this->hasMany(CampaignContribution::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'activa' && $this->starts_at <= today() && $this->ends_at >= today();
    }

    public function percent(): int
    {
        return (int) min(100, floor($this->collected_amount * 100 / $this->goal_amount));
    }
}
