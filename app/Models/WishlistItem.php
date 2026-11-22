<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use Illuminate\Database\Eloquent\Model;

class WishlistItem extends Model
{
    use BelongsToSpace;

    protected $fillable = ['name', 'flag', 'note', 'sort_order'];
}
