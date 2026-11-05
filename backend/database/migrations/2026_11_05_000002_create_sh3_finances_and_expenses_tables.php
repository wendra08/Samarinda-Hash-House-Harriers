<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sh3_finance_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // IN, OUT
            $table->string('source_type', 40); // membership_deduction, membership_forfeit, event_payment, sponsor_contribution, merchandise_sale, operational_expense
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('reference', 100)->nullable();
            $table->text('description');
            $table->timestamp('recorded_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'source_type']);
            $table->index('recorded_at');
        });

        Schema::create('sh3_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50); // konsumsi, jalur_marking, logistik, operasional, sewa, lainnya
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('expense_date');
            $table->string('receipt_proof')->nullable();
            $table->text('description');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['category', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sh3_expenses');
        Schema::dropIfExists('sh3_finance_ledgers');
    }
};

