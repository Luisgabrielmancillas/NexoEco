<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerAutomation extends Model
{
    protected $guarded = ['id'];

    public function user() { return $this->belongsTo(User::class); }

    protected $casts = ['moderation_blocked' => 'boolean', 'enabled' => 'boolean', 'hours' => 'array'];
}
