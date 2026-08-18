<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subtasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('productivity_item_id')->constrained('productivity_items')->cascadeOnDelete();
            $table->string('title', 300);
            $table->boolean('is_done')->default(false);
            $table->integer('position')->nullable();
            $table->timestamps();

            $table->index(['productivity_item_id', 'is_done']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subtasks');
    }
};
