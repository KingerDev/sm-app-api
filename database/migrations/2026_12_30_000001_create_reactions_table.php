<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reakcie na moment a na chvíľku — jedno emoji od každého z nás. Reakcie na
 * fotky ostávajú v `photo_reactions`, rovnako ako rozhovory pod nimi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('space_id')->default(1)->index();
            $table->string('reactable_type');
            $table->unsignedBigInteger('reactable_id');
            $table->string('who', 10);
            // zložené emoji (rodina, odtieň pleti) má viac znakov než jeden
            $table->string('emoji', 32);
            $table->timestamps();

            // jeden človek = jedna reakcia; nová starú nahradí
            $table->unique(['reactable_type', 'reactable_id', 'who']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
