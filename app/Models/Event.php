<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use BelongsToSpace;

    protected $fillable = ['title', 'date', 'date_end', 'kind', 'icon', 'note'];

    protected $casts = [
        'date'     => 'date',
        'date_end' => 'date',
    ];
}
