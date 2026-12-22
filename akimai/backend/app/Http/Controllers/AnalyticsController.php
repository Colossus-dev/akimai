<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    private const STATUS_RU = [
        'new' => 'Новое', 'assigned' => 'Назначено', 'in_progress' => 'В работе', 'review' => 'На согласовании',
        'done' => 'Выполнено', 'overdue' => 'Просрочено', 'cancelled' => 'Отменено',
    ];

    public function summary(AnalyticsService $analytics)
    {
        return response()->json($analytics->summary());
    }

    /** Потоковая выгрузка в CSV (UTF-8 с BOM, разделитель «;» — открывается в Excel без настроек). */
    public function exportAssignments(Request $request)
    {
        AuditLogger::log('report', null, 'export', ['report' => 'assignments'], $request->user());

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['№ поручения', 'Документ', 'Тема', 'Отдел', 'Исполнитель', 'Срок', 'Статус', 'Приоритет', 'Исполнено'], ';');
            DB::table('assignments as a')
                ->join('documents as d', 'd.id', '=', 'a.document_id')
                ->join('users as u', 'u.id', '=', 'a.assignee_id')
                ->leftJoin('departments as dep', 'dep.id', '=', 'a.department_id')
                ->select('a.id as id', 'd.number', 'd.subject', 'dep.name as dept', 'u.name as assignee', 'a.due_date', 'a.status', 'a.priority', 'a.completed_at')
                ->chunkById(2000, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->id, $r->number, $r->subject, $r->dept, $r->assignee, $r->due_date,
                            self::STATUS_RU[$r->status] ?? $r->status, ['низкий', 'обычный', 'высокий', 'срочный'][$r->priority] ?? $r->priority, $r->completed_at], ';');
                    }
                }, 'a.id', 'id');
            fclose($out);
        }, 'poruchenia-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
