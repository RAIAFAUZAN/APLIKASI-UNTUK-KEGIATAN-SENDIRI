<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('productivity_item_tag', function (Blueprint $table) {
            $table->foreignId('productivity_item_id')->constrained('productivity_items')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['productivity_item_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productivity_item_tag');
        Schema::dropIfExists('tags');
    }
};
