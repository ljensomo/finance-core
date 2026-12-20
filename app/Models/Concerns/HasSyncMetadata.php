<?php

namespace App\Models\Concerns;

use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Automatically populates UUIDs and increments optimistic concurrency versions
 * on create, update, soft-delete, and restore for offline-syncable models.
 */
trait HasSyncMetadata
{
    public static function bootHasSyncMetadata(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }

            if (empty($model->version) || (int) $model->version < 1) {
                $model->version = 1;
            }
        });

        static::updating(function (Model $model): void {
            if (SyncContext::isApplyingSync()) {
                return;
            }

            // Skip if only deleted_at is being cleared by restore() (handled in restored hook).
            if ($model->isDirty('deleted_at') && $model->deleted_at === null && count($model->getDirty()) <= 2) {
                return;
            }

            $currentVersion = (int) ($model->getOriginal('version') ?? $model->version ?? 0);
            $model->version = $currentVersion + 1;
        });

        static::deleted(function (Model $model): void {
            if (SyncContext::isApplyingSync()) {
                return;
            }

            if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                return;
            }

            static::withoutEvents(function () use ($model): void {
                $model->newQueryWithoutScopes()
                    ->whereKey($model->getKey())
                    ->increment('version');
            });

            $model->version = ((int) ($model->version ?? 0)) + 1;
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                if (SyncContext::isApplyingSync()) {
                    return;
                }

                static::withoutEvents(function () use ($model): void {
                    $model->newQueryWithoutScopes()
                        ->whereKey($model->getKey())
                        ->increment('version');
                });

                $model->version = ((int) ($model->version ?? 0)) + 1;
            });
        }
    }
}
