<?php

namespace App\Models\Concerns;

use App\Support\Space;
use Illuminate\Database\Eloquent\Builder;

/**
 * Každý dopyt na model sa obmedzí na priestor prihláseného a nový záznam ho
 * dostane sám. Je to globálny scope, nie podmienka v controlleroch — tú by
 * stačilo raz zabudnúť a cudzí účet by videl naše fotky.
 */
trait BelongsToSpace
{
    protected static function bootBelongsToSpace(): void
    {
        static::addGlobalScope('space', function (Builder $query) {
            $space = Space::id();

            if ($space !== null) {
                $query->where($query->getModel()->getTable().'.space_id', $space);

                return;
            }

            // Bez prihláseného pustíme všetko len príkazom v konzole (zálohy,
            // dopočítanie rozmerov). Požiadavka cez web bez priestoru nedostane nič.
            if (! app()->runningInConsole()) {
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            $model->space_id ??= Space::id() ?? Space::OURS;
        });
    }
}
