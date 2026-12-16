<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportIssue extends Model
{
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'from_date' => 'date', 'to_date' => 'date'];
}
