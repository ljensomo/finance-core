<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('billing_type', 20)->default('one_time'); // one_time | recurring
            $table->date('due_date');
            $table->string('recurrence_frequency', 20)->nullable(); // weekly | monthly | quarterly | yearly
            $table->date('recurrence_end_date')->nullable();
            $table->unsignedSmallInteger('reminder_days_before')->default(1);
            $table->boolean('is_active')->default(true);
            $table->boolean('sync_to_google')->default(false);
            $table->string('google_event_id')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('sync_error')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_active', 'due_date']);
        });

        Schema::create('billing_reminder_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_reminder_id')->constrained('billing_reminders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('occurrence_date');
            $table->string('status', 20)->default('pending'); // pending | paid | skipped
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['billing_reminder_id', 'occurrence_date'], 'billing_occurrence_unique');
            $table->index(['user_id', 'occurrence_date']);
        });

        Schema::create('google_calendar_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('google_email')->nullable();
            $table->string('calendar_id')->default('primary');
            $table->string('calendar_summary')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_calendar_connections');
        Schema::dropIfExists('billing_reminder_occurrences');
        Schema::dropIfExists('billing_reminders');
    }
};
