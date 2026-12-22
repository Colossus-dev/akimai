<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\User;
use App\Notifications\AssignmentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Жизненный цикл поручения (раздел 6.2 ТЗ): статусы, переходы, сроки, уведомления, журнал. */
class AssignmentWorkflow
{
    public function create(User $actor, Document $document, array $data): Assignment
    {
        $assignee = User::where('status', 'active')->find($data['assignee_id']);
        if (! $assignee) {
            throw ValidationException::withMessages(['assignee_id' => 'Исполнитель не найден или заблокирован.']);
        }
        // Руководитель отдела назначает только внутри своего отдела; руководство и канцелярия — по всему акимату
        if (! $actor->hasPermission('assignments.view_all') && $assignee->department_id !== $actor->department_id) {
            throw ValidationException::withMessages(['assignee_id' => 'Можно назначать только сотрудников своего отдела.']);
        }

        return DB::transaction(function () use ($actor, $document, $data, $assignee) {
            $a = Assignment::create([
                'document_id' => $document->id,
                'assignee_id' => $assignee->id,
                'created_by' => $actor->id,
                'department_id' => $assignee->department_id,
                'instructions' => $data['instructions'] ?? null,
                'due_date' => $data['due_date'],
                'priority' => (int) ($data['priority'] ?? 1),
                'status' => AssignmentStatus::Assigned,
            ]);
            if (! empty($data['participant_ids'])) {
                $a->participants()->sync(array_values(array_diff($data['participant_ids'], [$assignee->id])));
            }
            if ($document->status === DocumentStatus::Registered) {
                $document->update(['status' => DocumentStatus::InExecution]);
            }
            AuditLogger::log('assignment', $a->id, 'create', ['document_id' => $document->id, 'assignee_id' => $assignee->id, 'due' => $data['due_date']], $actor);
            $assignee->notify(new AssignmentNotification($this->payload($a, $document, 'assigned', "Вам назначено поручение по документу {$document->number}")));

            return $a;
        });
    }

    public function transition(Assignment $a, User $actor, string $to, array $data = []): Assignment
    {
        $from = $a->status->value;
        $rule = AssignmentStatus::transitions()[$from][$to] ?? null;
        if (! $rule) {
            throw ValidationException::withMessages(['status' => "Переход «{$from}» → «{$to}» недопустим."]);
        }

        $canApprove = $actor->hasPermission('assignments.approve') && $this->inScope($a, $actor);
        $canWork = $canApprove || $a->involves($actor);
        if (($rule === 'approve' && ! $canApprove) || ($rule === 'work' && ! $canWork)) {
            throw new HttpException(403, 'Недостаточно прав для смены статуса.');
        }

        $result = trim((string) ($data['result_text'] ?? $a->result_text));
        if ($to === 'review' && $result === '') {
            throw ValidationException::withMessages(['result_text' => 'Для передачи на согласование укажите результат исполнения.']);
        }

        return DB::transaction(function () use ($a, $actor, $to, $from, $result) {
            $a->status = AssignmentStatus::from($to);
            if ($result !== '') {
                $a->result_text = $result;
            }
            if ($to === 'done') {
                $a->completed_at = now();
            }
            $a->save();

            $this->syncDocument($a->document_id);
            AuditLogger::log('assignment', $a->id, 'status', ['from' => $from, 'to' => $to], $actor);

            $doc = Document::select('id', 'number')->find($a->document_id);
            $notify = match ($to) {
                'review' => [$a->created_by, 'review', "Результат по документу {$doc->number} ждёт согласования"],
                'done' => [$a->assignee_id, 'done', "Поручение по документу {$doc->number} принято"],
                'in_progress' => $from === 'review' ? [$a->assignee_id, 'returned', "Поручение по документу {$doc->number} возвращено на доработку"] : null,
                'cancelled' => [$a->assignee_id, 'cancelled', "Поручение по документу {$doc->number} отменено"],
                default => null,
            };
            if ($notify && $notify[0] !== $actor->id) {
                User::find($notify[0])?->notify(new AssignmentNotification($this->payload($a, $doc, $notify[1], $notify[2])));
            }

            return $a;
        });
    }

    /** Перенос срока — только с причиной, фиксируется в журнале (раздел 6.2). */
    public function changeDueDate(Assignment $a, User $actor, string $newDate, string $reason): Assignment
    {
        if (! ($actor->hasPermission('assignments.approve') && $this->inScope($a, $actor))) {
            throw new HttpException(403, 'Менять срок может руководитель отдела или руководство.');
        }
        if (! in_array($a->status->value, AssignmentStatus::open(), true)) {
            throw ValidationException::withMessages(['due_date' => 'Срок закрытого поручения изменить нельзя.']);
        }
        if (Carbon::parse($newDate)->lt(today())) {
            throw ValidationException::withMessages(['due_date' => 'Новый срок не может быть в прошлом.']);
        }

        $old = (string) $a->due_date;
        $a->due_date = $newDate;
        $a->reminded_at = null;
        if ($a->status === AssignmentStatus::Overdue) {
            $a->status = AssignmentStatus::InProgress;
        }
        $a->save();
        AuditLogger::log('assignment', $a->id, 'due_date_change', ['from' => $old, 'to' => $newDate, 'reason' => $reason], $actor);

        return $a;
    }

    public function inScope(Assignment $a, User $actor): bool
    {
        return $actor->hasPermission('assignments.view_all')
            || $a->created_by === $actor->id
            || ($actor->department_id !== null && $a->department_id === $actor->department_id);
    }

    /** Закрытый документ = все поручения завершены (и хотя бы одно исполнено). */
    private function syncDocument(int $documentId): void
    {
        $stats = DB::table('assignments')->where('document_id', $documentId)
            ->selectRaw("count(*) FILTER (WHERE status IN ('new','assigned','in_progress','review','overdue')) AS open_c,
                         count(*) FILTER (WHERE status = 'done') AS done_c")->first();
        if ($stats->open_c == 0 && $stats->done_c > 0) {
            Document::whereKey($documentId)->where('status', DocumentStatus::InExecution->value)->update(['status' => DocumentStatus::Closed->value]);
        }
    }

    public function payload(Assignment $a, object $doc, string $kind, string $message): array
    {
        return [
            'kind' => $kind, 'message' => $message, 'assignment_id' => $a->id, 'document_id' => $doc->id,
            'number' => $doc->number, 'due_date' => $a->due_date,
        ];
    }
}
