<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class Audit
{
    /** Parol va boshqa maxfiy maydonlar jurnalga yozilmaydi. */
    private const SKIP = ['password', 'remember_token', 'updated_at', 'created_at', 'deleted_at'];

    public static function record(string $action, ?string $description = null, ?string $subjectType = null, ?int $subjectId = null, ?int $departmentId = null, ?array $changes = null): void
    {
        $user = Auth::user();
        try {
            AuditLog::create([
                'user_id' => $user?->id,
                'user_label' => $user ? $user->name.' <'.$user->email.'>' : null,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'department_id' => $departmentId,
                'description' => $description ? mb_substr($description, 0, 255) : null,
                'changes' => $changes ? self::clean($changes) : null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e); // jurnal xatosi asosiy ishni to'xtatmasin
        }
    }

    public static function clean(array $changes): array
    {
        return array_diff_key($changes, array_flip(self::SKIP));
    }
}
