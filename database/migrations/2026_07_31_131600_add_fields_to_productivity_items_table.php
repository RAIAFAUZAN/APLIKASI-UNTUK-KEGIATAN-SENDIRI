<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productivity_items', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('productivity_items')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('estimated_hours', 5, 2)->nullable();
            $table->dateTime('notify_at')->nullable();
            $table->dateTime('snooze_until')->nullable();
            $table->boolean('is_private')->default(false);

            $table->index('parent_id');
            $table->index('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::table('productivity_items', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['assigned_to']);
            $table->dropColumn(['parent_id', 'assigned_to', 'estimated_hours', 'notify_at', 'snooze_until', 'is_private']);
        });
    }
};
