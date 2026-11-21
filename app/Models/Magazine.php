<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Magazine extends Model
{
    protected $fillable = ['title', 'subtitle', 'pages', 'source_slug'];

    protected $casts = ['pages' => 'array'];
}
