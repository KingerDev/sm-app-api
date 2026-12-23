<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use Illuminate\Database\Eloquent\Model;

/** Emoji, ktorým jeden z nás zareagoval na fotku. */
class PhotoReaction extends Model
{
    use BelongsToSpace;

    protected $fillable = ['photo_id', 'who', 'emoji'];

    // Chodí s každou fotkou každého momentu — viac než toto klient nepotrebuje.
    protected $visible = ['who', 'emoji'];
}
