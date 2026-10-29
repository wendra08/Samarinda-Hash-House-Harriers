<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->restrictOnDelete();
            $t->foreignId('participant_id')->constrained()->restrictOnDelete();
            $t->uuid('request_key');
            $t->unique(['participant_id', 'request_key']);
            $t->string('sponsor_name');
            $t->string('contact_phone', 20);
            $t->string('kind', 10);
            $t->unsignedBigInteger('proposed_value')->nullable();
            $t->text('description');
            $t->string('logo')->nullable();
            $t->string('proof')->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->unsignedBigInteger('verified_value')->nullable();
            $t->string('tier')->nullable();
            $t->foreignId('sponsor_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('sponsor_contribution_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_applications');
    }
};
