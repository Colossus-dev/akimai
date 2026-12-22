<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\User;
use App\Notifications\AssignmentNotification;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

class MarkOverdue extends Command
{
    protected $signature = 'akimai:mark-overdue';

    protected $description = 'Переводит просроченные поручения в статус «просрочено» и уведомляет исполнителя и руководителя';

    public function handle(): int
    {
        $n = 0;
        Assignment::query()
            ->whereIn('status', ['new', 'assigned', 'in_progress'])
            ->where('due_date', '<', today())
            ->with('document:id,number')
            ->chunkById(500, function ($rows) use (&$n) {
                $ids = $rows->pluck('id');
                Assignment::whereIn('id', $ids)->update(['status' => 'overdue', 'updated_at' => now()]);
                foreach ($rows as $a) {
                    $payload = ['kind' => 'overdue', 'message' => "Просрочено поручение по документу {$a->document->number}",
                        'assignment_id' => $a->id, 'document_id' => $a->document_id, 'number' => $a->document->number, 'due_date' => $a->due_date];
                    foreach (array_unique([$a->assignee_id, $a->created_by]) as $uid) {
                        User::withoutEagerLoads()->find($uid)?->notify(new AssignmentNotification($payload));
                    }
                    AuditLogger::log('assignment', $a->id, 'overdue', [], null);
                }
                $n += $rows->count();
            });

        $this->info("Переведено в просрочку: {$n}");

        return self::SUCCESS;
    }
}
