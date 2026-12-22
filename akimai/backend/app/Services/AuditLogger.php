<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Единая точка записи в журнал действий (раздел 11 ТЗ). */
class AuditLogger
{
    /**
     * @param  bool  $deferred  true — запись после отправки ответа (для частых «просмотров»),
     *                          false — синхронно (для критичных действий: вход, регистрация, выгрузка)
     */
    public static function log(
        string $entity,
        int|string|null $id,
        string $action,
        array $meta = [],
        ?User $user = null,
        bool $deferred = false,
    ): void {
        $row = [
            'user_id' => ($user ?? auth()->user())?->id,
            'entity_type' => $entity,
            'entity_id' => $id !== null ? (string) $id : null,
            'action' => $action,
            'meta' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ];
        $write = fn () => DB::table('action_logs')->insert($row);

        $deferred ? app()->terminating($write) : $write();
    }
}
