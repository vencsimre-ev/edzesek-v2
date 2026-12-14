<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type');
            $table->date('occurred_on');
            $table->string('source');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('amount_huf')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('submission_id')->unique();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['participant_id', 'occurred_on']);
        });
        DB::statement('CREATE UNIQUE INDEX payments_active_attendance_unique ON payments (attendance_id) WHERE attendance_id IS NOT NULL AND voided_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
