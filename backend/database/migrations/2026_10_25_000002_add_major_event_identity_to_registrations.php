<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_participants', function (Blueprint $table) {
            $table->string('hash_number', 30)->nullable();
            $table->string('community')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_participants', fn (Blueprint $table) => $table->dropColumn(['hash_number', 'community']));
    }
};
