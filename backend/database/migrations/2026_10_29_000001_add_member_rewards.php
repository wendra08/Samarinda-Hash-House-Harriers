<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('rupiah_per_point')->default(25000);
            $table->json('tiers');
            $table->timestamps();
        });
        DB::table('reward_settings')->insert(['id' => 1, 'rupiah_per_point' => 25000,
            'tiers' => json_encode([
                ['name' => 'Bronze', 'minimum' => 0],
                ['name' => 'Silver', 'minimum' => 101],
                ['name' => 'Gold', 'minimum' => 201],
                ['name' => 'Platinum', 'minimum' => 301],
                ['name' => 'Diamond', 'minimum' => 501],
            ]),
            'created_at' => now(), 'updated_at' => now()]);
        Schema::table('participants', function (Blueprint $table) {
            $table->unsignedInteger('reward_debt')->default(0);
            $table->unsignedInteger('tier_points')->default(0);
        });
        Schema::create('reward_buckets', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type');
            $table->unsignedBigInteger('owner_id');
            $table->string('category');
            $table->bigInteger('remainder_minor')->default(0);
            $table->unique(['owner_type', 'owner_id', 'category']);
        });
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->string('reward_category')->nullable()->index();
            $table->decimal('eligible_amount', 16, 2)->nullable();
            $table->bigInteger('remainder_delta')->default(0);
        });
        Schema::create('sponsor_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('kind');
            $table->decimal('value', 16, 2);
            $table->string('description', 1000);
            $table->string('reference')->unique();
            $table->unsignedInteger('point_rate');
            $table->unsignedInteger('points');
            $table->unsignedInteger('member_points')->default(0);
            $table->bigInteger('member_remainder_delta')->default(0);
            $table->bigInteger('remainder_delta')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_contributions');
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->dropColumn(['reward_category', 'eligible_amount', 'remainder_delta']);
        });
        Schema::dropIfExists('reward_settings');
        Schema::dropIfExists('reward_buckets');
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['reward_debt', 'tier_points']);
        });
    }
};
