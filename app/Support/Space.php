<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Priestor = jeden pár a jeho dáta. Náš má číslo 1; testovací účet pre
 * kontrolu v obchodoch má vlastný, aby nevidel naše momenty ani fotky.
 *
 * Priestor sa berie z prihláseného používateľa. V konzole (príkazy, seedery)
 * nikto prihlásený nie je — tam sa dá nastaviť cez run().
 */
class Space
{
    public const OURS = 1;

    private static ?int $forced = null;

    public static function id(): ?int
    {
        return self::$forced ?? Auth::user()?->space_id;
    }

    /** Vykoná kód tak, akoby ho robil niekto z daného priestoru. */
    public static function run(int $spaceId, Closure $callback): mixed
    {
        $before = self::$forced;
        self::$forced = $spaceId;

        try {
            return $callback();
        } finally {
            self::$forced = $before;
        }
    }
}
