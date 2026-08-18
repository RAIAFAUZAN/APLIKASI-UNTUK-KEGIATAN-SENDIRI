<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habit_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('productivity_item_id')->constrained('productivity_items')->cascadeOnDelete();
            $table->date('completed_at');
            $table->timestamps();

            $table->unique(['productivity_item_id', 'completed_at']);
            $table->index(['productivity_item_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habit_completions');
    }
};
