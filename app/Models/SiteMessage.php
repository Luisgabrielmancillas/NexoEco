<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['buttons' => 'array', 'weekdays' => 'array', 'enabled' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function activeNow(): bool
    {
        $now = now();
        $local = $now->copy()->timezone('America/Mexico_City');
        return $this->enabled
            && (! $this->starts_at || $now->gte($this->starts_at))
            && (! $this->ends_at || $now->lt($this->ends_at))
            && (! $this->weekdays || in_array($local->dayOfWeekIso, $this->weekdays))
            && (! $this->daily_start || $local->format('H:i:s') >= $this->daily_start)
            && (! $this->daily_end || $local->format('H:i:s') < $this->daily_end);
    }
}
