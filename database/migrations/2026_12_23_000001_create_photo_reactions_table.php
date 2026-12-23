<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reakcie na fotku — jedno emoji od každého z nás. Nie je to pripnutie
 * (`photos.is_pinned`): to je spoločné a vyberá fotky do koláží a Wrapped,
 * reakcia patrí tomu, kto ju dal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('space_id')->default(1)->index();
            $table->foreignId('photo_id')->constrained()->cascadeOnDelete();
            $table->string('who', 10);
            // zložené emoji (rodina, odtieň pleti) má viac znakov než jeden
            $table->string('emoji', 32);
            $table->timestamps();

            // jeden človek = jedna reakcia; nová starú nahradí
            $table->unique(['photo_id', 'who']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_reactions');
    }
};
