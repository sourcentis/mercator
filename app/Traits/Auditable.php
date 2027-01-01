<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    /**
     * Register model event listeners that create audit logs when the model is created, updated, or deleted.
     */
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            self::audit('created', $model);
        });

        static::updated(function (Model $model): void {
            self::audit('updated', $model);
        });

        static::deleted(function (Model $model): void {
            self::audit('deleted', $model);
        });
    }

    /**
     * Create an audit log entry for the given model with the provided description.
     *
     * Records an AuditLog containing the description, the model's id and class as the subject,
     * the current authenticated user's id (if any), the model's serialized properties, and the
     * client's IP address (if available). The `properties` column is a TEXT column (64KB max),
     * so if the serialized model doesn't fit, properties is stored as null instead of being
     * truncated, which would otherwise corrupt the JSON.
     *
     * AuditLog casts `properties` as `collection`, which JSON-encodes the value on save. Passing
     * an already-JSON-encoded string here would get encoded a second time (escaping every quote
     * and backslash), roughly doubling its size and defeating the length check below — so the
     * array form is passed instead and measured via a single json_encode(), matching what
     * Eloquent will actually store.
     *
     * Credentials are always removed, even if the model forgets to list them in `$hidden`:
     * the audit log is readable by non-administrators.
     *
     * @param  string  $description  A short description of the action to record (e.g., "created", "updated", "deleted").
     * @param  Model  $model  The Eloquent model instance being audited.
     */
    protected static function audit(string $description, Model $model): void
    {
        $properties = Arr::except($model->toArray(), ['password', 'remember_token']);
        $encoded = json_encode($properties);

        AuditLog::query()->create([
            'description' => $description,
            'subject_id' => $model->id ?? null,
            'subject_type' => $model::class,
            'user_id' => Auth::id(),
            'properties' => ($encoded !== false && strlen($encoded) <= 65534) ? $properties : null,
            'host' => request()->ip() ?? null,
        ]);
    }
}
