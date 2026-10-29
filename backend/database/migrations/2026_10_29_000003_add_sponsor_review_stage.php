<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('sponsor_applications',function(Blueprint $t){
  $t->foreignId('sponsor_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
  $t->timestamp('sponsor_reviewed_at')->nullable(); $t->text('sponsor_review_note')->nullable();
 }); }
 public function down(): void { Schema::table('sponsor_applications',function(Blueprint $t){
  $t->dropConstrainedForeignId('sponsor_reviewed_by'); $t->dropColumn(['sponsor_reviewed_at','sponsor_review_note']);
 }); }
};
