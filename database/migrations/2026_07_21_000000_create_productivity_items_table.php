<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productivity_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->dateTime('due_at')->nullable();
            $table->string('repeat_rule', 80)->nullable();
            $table->boolean('is_done')->default(false);
            $table->dateTime('done_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'is_done']);
            $table->index('due_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productivity_items');
    }
};
