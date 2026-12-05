<?php

namespace App\Models\Concerns;

use App\Support\SkDate;

/** „dnes" / „včera" / „13. máj" — appka to inak počíta z časovej značky sama. */
trait HasWhenLabel
{
    public function getWhenAttribute(): string
    {
        $at = $this->created_at;

        if (! $at) {
            return '';
        }

        if ($at->isToday()) {
            return 'dnes';
        }

        if ($at->isYesterday()) {
            return 'včera';
        }

        // rovnaký tvar ako pri chvíľkach: „13. máj", rok len keď nie je tento
        $label = $at->day.'. '.SkDate::MONTHS_SHORT[$at->month];

        return $at->year === now()->year ? $label : $label.' '.$at->year;
    }
}
