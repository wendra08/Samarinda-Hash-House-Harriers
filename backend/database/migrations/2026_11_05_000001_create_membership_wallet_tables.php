<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->unsignedBigInteger('wallet_balance')->default(0)->after('point_balance');
        });

        Schema::table('membership_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('wallet_balance')->default(0)->after('price');
        });

        Schema::table('event_participants', function (Blueprint $table) {
            $table->unsignedBigInteger('wallet_deducted')->default(0)->after('amount');
            $table->unsignedBigInteger('discount_amount')->default(0)->after('wallet_deducted');
        });

        Schema::create('membership_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_history_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_participant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // CREDIT, DEBIT, FORFEIT, REFUND
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('description', 255);
            $table->timestamps();

            $table->index(['participant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_wallet_transactions');

        Schema::table('event_participants', function (Blueprint $table) {
            $table->dropColumn(['wallet_deducted', 'discount_amount']);
        });

        Schema::table('membership_histories', function (Blueprint $table) {
            $table->dropColumn('wallet_balance');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('wallet_balance');
        });
    }
};

