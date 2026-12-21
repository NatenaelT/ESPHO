<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    private const REDACT = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'file_key', 'proof_file_key', 'license_number', 'token', 'secret', 'private_key'];

    public static function record(string $action, ?Model $entity = null, array $changes = [], ?int $actorId = null): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actorId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey(),
            'changes' => self::redact($changes) ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /** Record the dirty attributes of a model before/after save. */
    public static function diff(Model $model): array
    {
        $out = [];
        foreach ($model->getDirty() as $key => $new) {
            $out[$key] = ['from' => $model->getOriginal($key), 'to' => $new];
        }

        return $out;
    }

    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACT, true)) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }

        return $data;
    }
}
