<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vlastné časopisy. Na rozdiel od koláže sa neukladá obrázok, ale zoznam strán:
 * časopis sa dá kedykoľvek otvoriť a prepísať, a fotky v ňom sú len odkazy na
 * tie, čo už na serveri ležia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magazines', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->json('pages');
            // Moment, z ktorého návrh vznikol — appka podľa neho ponúkne už upravenú verziu
            $table->string('source_slug')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magazines');
    }
};
