<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Prihlasuje sa menom, nie e-mailom — e-maily sú tu vymyslené (s@sm.app) a
// nikto si ich nepamätá. E-mail ostáva v tabuľke a prihlásiť sa ním dá ďalej,
// aby staršia inštalácia appky neprestala fungovať v deň nasadenia.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
        });

        // Východzie meno je časť e-mailu pred zavináčom (s@sm.app → „s").
        // Každý si ho potom zmení v appke.
        $taken = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', strstr($user->email, '@', true) ?: '')) ?: 'user';
            $username = $base;
            for ($i = 2; in_array($username, $taken, true); $i++) {
                $username = $base . $i;
            }
            $taken[] = $username;

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
