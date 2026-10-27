<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('event_logo')->nullable();
            $table->string('rundown_pdf')->nullable();
            $table->json('run_categories')->nullable();
            $table->text('participant_notes')->nullable();
            $table->string('route_title')->nullable();
            $table->text('route_description')->nullable();
            $table->text('route_map_url')->nullable();
            $table->unsignedInteger('route_elevation')->nullable();
            $table->unsignedInteger('route_water_stations')->nullable();
            $table->string('route_surface')->nullable();
            $table->string('route_gpx_note')->nullable();
        });
        Schema::table('event_participants', function (Blueprint $table) {
            $table->string('run_category_id', 80)->nullable();
            $table->string('run_category_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_participants', fn (Blueprint $table) => $table->dropColumn(['run_category_id', 'run_category_name']));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['event_logo', 'rundown_pdf', 'run_categories', 'participant_notes', 'route_title', 'route_description', 'route_map_url', 'route_elevation', 'route_water_stations', 'route_surface', 'route_gpx_note']));
    }
};
