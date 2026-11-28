<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes one line to the audit log.
 *   Audit::log('company.created', $company, ['name' => $company->name]);
 */
class Audit
{
    public static function log(string $action, ?Model $subject = null, array $changes = [], ?int $companyId = null, ?int $userId = null): void
    {
        $request = request();
        $user = $request?->user();

        AuditLog::create([
            'company_id' => $companyId ?? $user?->company_id,
            'user_id' => $userId ?? $user?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }
}
