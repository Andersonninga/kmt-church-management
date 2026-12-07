<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(string $action, ?Model $subject, string $description, array $old = [], array $new = []): AuditLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'description' => Str::limit($description, 495),
            'old_values' => $this->clean($old),
            'new_values' => $this->clean($new),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 495) : null,
        ]);
    }

    private function clean(array $values): ?array
    {
        unset($values['password'], $values['remember_token']);

        return $values === [] ? null : $values;
    }
}
