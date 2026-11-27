<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adresy zariadení pre push notifikácie (tokeny služby Expo).
 *
 * Token patrí zariadeniu, nie človeku: keď sa na tom istom telefóne prihlási
 * ten druhý, token sa prepíše na neho — preto je jedinečný token, nie dvojica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 200)->unique();
            $table->string('platform', 10)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
};
