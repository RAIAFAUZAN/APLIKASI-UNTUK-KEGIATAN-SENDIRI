<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kanban_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('list_id')->constrained('kanban_lists')->cascadeOnDelete();
            $table->unsignedBigInteger('productivity_item_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->index('productivity_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanban_cards');
    }
};