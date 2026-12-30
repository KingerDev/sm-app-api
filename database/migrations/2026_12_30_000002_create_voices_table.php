<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hlasovky — pri chvíľke, pri momente a v rozhovoroch.
 *
 * Jedna tabuľka pre všetko, lebo nahrávka je všade tá istá vec. Čítajú ju
 * `/moments` aj `/notes`, takže na serveri musí byť skôr než kód, ktorý ju číta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('space_id')->default(1)->index();
            $table->morphs('voiceable');
            $table->string('who', 10);
            $table->string('path');
            // v sekundách; meria ju telefón, server zvuk neotvára
            $table->unsignedSmallInteger('duration');
            // výšky stĺpčekov vlny 0–100, tiež z telefónu
            $table->json('peaks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voices');
    }
};
