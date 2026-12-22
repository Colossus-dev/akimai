<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\User;
use App\Notifications\AssignmentNotification;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'akimai:remind';

    protected $description = 'Напоминания о приближающихся сроках (по приоритету: срочные и высокие — за 3 дня, остальные — за 1 день)';

    public function handle(): int
    {
        $n = 0;
        Assignment::query()
            ->whereIn('status', ['assigned', 'in_progress'])->whereNull('reminded_at')
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('priority', '>=', 2)->where('due_date', '<=', today()->addDays(3)))
                ->orWhere(fn ($w) => $w->where('priority', '<', 2)->where('due_date', '<=', today()->addDay())))
            ->where('due_date', '>=', today())
            ->with('document:id,number')
            ->chunkById(500, function ($rows) use (&$n) {
                foreach ($rows as $a) {
                    $left = (int) today()->diffInDays($a->due_date, false);
                    $when = $left <= 0 ? 'сегодня' : "через {$left} дн.";
                    User::withoutEagerLoads()->find($a->assignee_id)?->notify(new AssignmentNotification([
                        'kind' => 'due_soon', 'message' => "Срок исполнения по документу {$a->document->number}: {$when}",
                        'assignment_id' => $a->id, 'document_id' => $a->document_id, 'number' => $a->document->number, 'due_date' => $a->due_date,
                    ]));
                    $a->forceFill(['reminded_at' => now()])->saveQuietly();
                    $n++;
                }
            });
        $this->info("Напоминаний отправлено: {$n}");

        return self::SUCCESS;
    }
}
