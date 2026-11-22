<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oddelenie dát podľa priestoru (páru). Všetko doterajšie ostáva v priestore 1.
 *
 * Kľúče, ktoré boli jedinečné v celej tabuľke (slug momentu…), sú po novom
 * jedinečné v rámci priestoru — inak by si dva páry navzájom blokovali názvy
 * a z chyby by sa dalo zistiť, aké momenty má ten druhý.
 */
return new class extends Migration
{
    private const TABLES = [
        'users', 'settings', 'moments', 'bucket_categories', 'bucket_items', 'countries',
        'capsules', 'monthly_wrappeds', 'photos', 'events', 'wishlist_items', 'notes',
        'collages', 'collage_gifts', 'photo_comments', 'magazines',
    ];

    private const UNIQUES = [
        'settings' => 'key',
        'moments' => 'slug',
        'bucket_categories' => 'slug',
        'capsules' => 'slug',
        'monthly_wrappeds' => 'wrapped_id',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('space_id')->default(1)->index();
            });
        }

        foreach (self::UNIQUES as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->dropUnique([$column]);
                $t->unique(['space_id', $column]);
            });
        }
    }

    public function down(): void
    {
        foreach (self::UNIQUES as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->dropUnique(['space_id', $column]);
                $t->unique([$column]);
            });
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['space_id']);
                $t->dropColumn('space_id');
            });
        }
    }
};
