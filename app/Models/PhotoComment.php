<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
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
    use HasWhenLabel;

    protected $fillable = ['photo_id', 'who', 'text'];

    protected $appends = ['when'];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }
}
