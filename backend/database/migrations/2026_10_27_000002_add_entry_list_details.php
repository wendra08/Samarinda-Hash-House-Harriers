<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('event_participants', function (Blueprint $table) {
            $table->string('participant_city', 100)->nullable();
            $table->string('jersey_size', 10)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('event_participants', fn (Blueprint $table) => $table->dropColumn(['participant_city', 'jersey_size']));
    }
};
