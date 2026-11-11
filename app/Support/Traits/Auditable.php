<?php

namespace App\Support\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function ($model) {
            self::logAudit('created', $model);
        });

        static::updated(function ($model) {
            self::logAudit('updated', $model);
        });

        static::deleted(function ($model) {
            self::logAudit('deleted', $model);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                self::logAudit('restored', $model);
            });
        }
    }

    protected static function logAudit($event, $model)
    {
        $oldValues = [];
        $newValues = [];

        if ($event === 'updated') {
            $oldValues = $model->getOriginal();
            $newValues = $model->getAttributes();

            $changes = $model->getChanges();
            $oldValues = array_intersect_key($oldValues, $changes);
            $newValues = array_intersect_key($newValues, $changes);

            $hidden = $model->getHidden();
            $oldValues = array_diff_key($oldValues, array_flip($hidden));
            $newValues = array_diff_key($newValues, array_flip($hidden));
        } elseif ($event === 'created') {
            $newValues = $model->getAttributes();
            $hidden = $model->getHidden();
            $newValues = array_diff_key($newValues, array_flip($hidden));
        } elseif ($event === 'deleted') {
            $oldValues = $model->getAttributes();
            $hidden = $model->getHidden();
            $oldValues = array_diff_key($oldValues, array_flip($hidden));
        }

        if ($event === 'updated' && empty($oldValues) && empty($newValues)) {
            return;
        }

        try {
            AuditLog::create([
                'user_id' => Auth::guard('web')->id(),
                'event' => $event,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'old_values' => ! empty($oldValues) ? $oldValues : null,
                'new_values' => ! empty($newValues) ? $newValues : null,
                'url' => Request::fullUrl(),
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Failsafe: logging an audit event must never fail the underlying transaction
            logger()->warning('Auditable logging failed: '.$e->getMessage(), [
                'model' => get_class($model),
                'key' => $model->getKey(),
                'event' => $event,
            ]);
        }
    }
}
