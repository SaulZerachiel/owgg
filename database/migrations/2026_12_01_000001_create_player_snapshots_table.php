<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('player_id');
            $table->date('week_start');
            $table->json('data');
            $table->timestamps();

            $table->foreign('player_id')
                ->references('player_id')
                ->on('profiles')
                ->cascadeOnDelete();
            $table->unique(['player_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_snapshots');
    }
};
