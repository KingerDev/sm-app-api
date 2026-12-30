<?php

namespace App\Models\Concerns;

use App\Models\Voice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Vec, ku ktorej patrí najviac jedna hlasovka (chvíľka, správa v rozhovore). */
trait HasVoice
{
    public function voice(): MorphOne
    {
        return $this->morphOne(Voice::class, 'voiceable');
    }

    protected static function bootHasVoice(): void
    {
        static::deleting(function (Model $model) {
            // Mäkko zmazaná chvíľka sa dá vrátiť, a to aj s hlasovkou.
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->voice?->delete();
        });
    }
}
