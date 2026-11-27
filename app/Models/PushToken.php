<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Zámerne bez `BelongsToSpace`: token patrí používateľovi a posiela sa naň
 * vždy cez neho, takže priestor stráži už výber príjemcov v `Push`.
 */
class PushToken extends Model
{
    protected $fillable = ['user_id', 'token', 'platform'];
}
