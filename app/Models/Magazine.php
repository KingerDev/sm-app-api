<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use Illuminate\Database\Eloquent\Model;

class Magazine extends Model
{
    use BelongsToSpace;

    protected $fillable = ['title', 'subtitle', 'pages', 'source_slug'];

    protected $casts = ['pages' => 'array'];
}
