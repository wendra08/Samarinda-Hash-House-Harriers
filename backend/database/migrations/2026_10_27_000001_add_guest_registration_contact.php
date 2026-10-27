<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('contact_email')->nullable();
        });
    }

    public function down(): void
    {
        // Keep nullable identity emails: guest records may already exist without one.
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn('contact_email'));
    }
};
