<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productivity_items', function (Blueprint $table) {
            $table->boolean('sent_to_admin')->default(false)->after('is_private');
            $table->index('sent_to_admin');
        });
    }

    public function down(): void
    {
        Schema::table('productivity_items', function (Blueprint $table) {
            $table->dropIndex(['sent_to_admin']);
            $table->dropColumn('sent_to_admin');
        });
    }
};
