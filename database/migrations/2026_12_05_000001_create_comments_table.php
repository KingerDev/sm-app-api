<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rozhovor pod momentom a pod chvíľkou. Rozhovory pod fotkami ostávajú vo
 * vlastnej tabuľke (`photo_comments`) — tá je staršia a prvá správa v nej
 * slúži aj ako popisok fotky v koláži.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('space_id')->default(1)->index();
            // vlákno sa vždy číta celé a v poradí, v akom vzniklo
            $table->morphs('commentable');
            $table->string('who', 10);
            $table->text('text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
