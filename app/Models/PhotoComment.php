<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use App\Models\Concerns\HasVoice;
use App\Models\Concerns\HasWhenLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jedna správa v rozhovore pod fotkou. Autor je 'S' / 'M' rovnako ako pri
 * chvíľkach — dvaja ľudia, žiadne účty navyše.
 */
class PhotoComment extends Model
{
    use BelongsToSpace;
    use HasVoice;
    use HasWhenLabel;

    protected $fillable = ['photo_id', 'who', 'text'];

    protected $appends = ['when'];

    // Hlasovka chodí so správou vždy — bez nej by bola prázdna bublina.
    protected $with = ['voice'];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }
}
