<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSpace;
use App\Models\Concerns\HasWhenLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/** Hlasovka pri chvíľke, pri momente alebo ako správa v rozhovore. */
class Voice extends Model
{
    use BelongsToSpace;
    use HasWhenLabel;

    protected $fillable = ['who', 'path', 'duration', 'peaks'];

    protected $casts = [
        'duration' => 'integer',
        'peaks' => 'array',
    ];

    protected $appends = ['url', 'when'];

    protected $hidden = ['voiceable_type', 'voiceable_id', 'space_id', 'path', 'updated_at'];

    public function voiceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk(config('filesystems.media'))->url($this->path);
    }

    /** „0:07" — do notifikácie, kde sa prehrať nedá. */
    public function clock(): string
    {
        return sprintf('%d:%02d', intdiv($this->duration, 60), $this->duration % 60);
    }

    protected static function booted(): void
    {
        static::deleting(function (Voice $voice) {
            Storage::disk(config('filesystems.media'))->delete($voice->path);
        });
    }
}
