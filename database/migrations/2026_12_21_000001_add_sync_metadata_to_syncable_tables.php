<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tables that participate in bi-directional offline sync.
     *
     * @var list<string>
     */
    private array $syncableTables = [
        'categories',
        'sub_categories',
        'budgets',
        'budget_items',
        'wishlist_groups',
        'transactions',
        'wishlists',
        'wishlist_savings',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->syncableTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'uuid')) {
                    $table->string('uuid', 36)->nullable()->after('id');
                }
                if (! Schema::hasColumn($tableName, 'version')) {
                    $table->unsignedBigInteger('version')->default(1)->after('updated_at');
                }
                if (! Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->softDeletes();
                }
                $table->index('updated_at', "{$tableName}_updated_at_idx");
            });

            DB::table($tableName)
                ->whereNull('uuid')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($tableName) {
                    foreach ($rows as $row) {
                        DB::table($tableName)
                            ->where('id', $row->id)
                            ->update([
                                'uuid' => (string) Str::uuid(),
                                'version' => $row->version ?? 1,
                            ]);
                    }
                });

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unique('uuid', "{$tableName}_uuid_unique");
            });
        }

        Schema::table('wishlist_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('wishlist_categories', 'deleted_at')) {
                $table->softDeletes();
            }
            $table->index('updated_at', 'wishlist_categories_updated_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wishlist_categories', function (Blueprint $table) {
            $table->dropIndex('wishlist_categories_updated_at_idx');
            if (Schema::hasColumn('wishlist_categories', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        foreach (array_reverse($this->syncableTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropUnique("{$tableName}_uuid_unique");
                $table->dropIndex("{$tableName}_updated_at_idx");

                if (Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
                if (Schema::hasColumn($tableName, 'version')) {
                    $table->dropColumn('version');
                }
                if (Schema::hasColumn($tableName, 'uuid')) {
                    $table->dropColumn('uuid');
                }
            });
        }
    }
};
