<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Journal d'audit : écriture seule. */
class Audit
{
    public static function log(string $action, ?object $subject = null, ?int $patientId = null, ?array $changes = null): void
    {
        $request = request();
        DB::table('audit_logs')->insert([
            'cabinet_id' => app(CurrentCabinet::class)->id(),
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject->id ?? null,
            'patient_id' => $patientId,
            'changes' => $changes ? json_encode($changes) : null,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
