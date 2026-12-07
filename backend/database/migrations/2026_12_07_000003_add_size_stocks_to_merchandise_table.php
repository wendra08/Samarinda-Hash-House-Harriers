<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchandise', function (Blueprint $table) {
            $table->json('size_stocks')->nullable()->after('size_options');
        });
    }

    public function down(): void
    {
        Schema::table('merchandise', function (Blueprint $table) {
            $table->dropColumn('size_stocks');
        });
    }
};
