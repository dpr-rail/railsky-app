<?php

namespace App\Concerns;

use App\Services\AuditLogService;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            app(AuditLogService::class)->log(
                'created',
                $model,
                [],
                $model->getAuditableAttributes(),
                static::getAuditTags()
            );
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            if (empty($dirty)) {
                return;
            }

            $oldValues = array_intersect_key($model->getOriginal(), $dirty);
            $newValues = array_intersect_key($model->getAttributes(), $dirty);

            app(AuditLogService::class)->log(
                'updated',
                $model,
                $oldValues,
                $newValues,
                static::getAuditTags()
            );
        });

        static::deleted(function ($model) {
            $event = method_exists($model, 'isForceDeleting') && $model->isForceDeleting()
                ? 'force_deleted'
                : 'deleted';

            app(AuditLogService::class)->log(
                $event,
                $model,
                $model->getAuditableAttributes(),
                [],
                static::getAuditTags()
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                app(AuditLogService::class)->log(
                    'restored',
                    $model,
                    [],
                    $model->getAuditableAttributes(),
                    static::getAuditTags()
                );
            });
        }
    }

    protected function getAuditableAttributes(): array
    {
        $excluded = array_merge(
            $this->getHidden(),
            $this->auditExclude ?? [],
            ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes']
        );

        return array_diff_key($this->getAttributes(), array_flip($excluded));
    }

    protected static function getAuditTags(): ?string
    {
        return defined('static::AUDIT_TAGS') ? static::AUDIT_TAGS : null;
    }
}
