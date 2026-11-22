<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nastavenia páru (kľúč → hodnota). Tabuľka nemá model, takže priestor tu
 * treba strážiť ručne — preto k nej nikto nemá chodiť priamo cez DB::table.
 */
class Settings
{
    private static function table(): Builder
    {
        return DB::table('settings')->where('space_id', Space::id() ?? Space::OURS);
    }

    public static function get(string $key): ?string
    {
        return self::table()->where('key', $key)->value('value');
    }

    public static function all(): Collection
    {
        return self::table()->pluck('value', 'key');
    }

    public static function set(string $key, ?string $value): void
    {
        DB::table('settings')->updateOrInsert(
            ['space_id' => Space::id() ?? Space::OURS, 'key' => $key],
            ['value' => $value, 'updated_at' => now()]
        );
    }
}
