<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use App\Models\Concerns\HasVoice;
use App\Models\Concerns\HasWhenLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Jedna správa v rozhovore pod momentom alebo chvíľkou. Autor je 'S' / 'M'
 * ako všade inde — dvaja ľudia, žiadne účty navyše.
 */
class Comment extends Model
{
    use BelongsToSpace;
    use HasVoice;
    use HasWhenLabel;

    protected $fillable = ['who', 'text'];

    protected $appends = ['when'];

    // Hlasovka chodí so správou vždy — bez nej by bola prázdna bublina.
    protected $with = ['voice'];

    protected $hidden = ['commentable_type', 'commentable_id', 'space_id'];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
