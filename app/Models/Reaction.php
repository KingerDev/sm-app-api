<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use Illuminate\Database\Eloquent\Model;

/** Emoji, ktorým jeden z nás zareagoval na moment alebo chvíľku. */
class Reaction extends Model
{
    use BelongsToSpace;

    protected $fillable = ['who', 'emoji'];

    // Chodí s každým momentom a chvíľkou — viac než toto klient nepotrebuje.
    protected $visible = ['who', 'emoji'];
}
