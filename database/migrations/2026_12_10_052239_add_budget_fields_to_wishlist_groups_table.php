<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wishlist_groups', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('budget_id')
                ->nullable()
                ->after('notes')
                ->constrained('budgets')
                ->nullOnDelete();
            $table->foreignId('category_id')
                ->nullable()
                ->after('budget_id')
                ->constrained('categories')
                ->nullOnDelete();
            $table->foreignId('budget_item_id')
                ->nullable()
                ->after('category_id')
                ->constrained('budget_items')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wishlist_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('budget_item_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('budget_id');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
