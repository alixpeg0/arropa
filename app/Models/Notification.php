<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::created(fn (self $n) => \Illuminate\Support\Facades\DB::afterCommit(
            fn () => app(\App\Services\WebPushService::class)->send($n)));
    }
}
