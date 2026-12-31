<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->boolean('is_recurring')->default(false)->after('tag');
            $table->string('recurrence_frequency', 32)->nullable()->after('is_recurring');
            $table->date('recurrence_end_date')->nullable()->after('recurrence_frequency');
            $table->unsignedBigInteger('recurring_source_id')->nullable()->after('recurrence_end_date');

            $table->index(['is_recurring', 'recurring_source_id'], 'budget_items_recurring_idx');
        });
    }

    public function down(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->dropIndex('budget_items_recurring_idx');
            $table->dropColumn([
                'is_recurring',
                'recurrence_frequency',
                'recurrence_end_date',
                'recurring_source_id',
            ]);
        });
    }
};
