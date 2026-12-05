<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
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
    use HasWhenLabel;

    protected $fillable = ['who', 'text'];

    protected $appends = ['when'];

    protected $hidden = ['commentable_type', 'commentable_id', 'space_id'];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }
}
