<?php

namespace App\Console\Commands;

use App\Models\MlPrediction;
use App\Services\MlClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ScoreRisk extends Command
{
    protected $signature = 'akimai:score-risk';

    protected $description = 'Пересчитывает вероятность просрочки для активных поручений (ML, раздел 7 ТЗ)';

    public function handle(MlClient $ml): int
    {
        // Признаки по исполнителям и отделам считаем двумя запросами, а не по запросу на поручение
        $byUser = DB::table('assignments')
            ->where('created_at', '>=', now()->subDays(90))
            ->selectRaw("assignee_id,
                count(*) FILTER (WHERE status IN ('new','assigned','in_progress','review','overdue')) AS open_c,
                avg(CASE WHEN status = 'overdue' OR (status = 'done' AND completed_at::date > due_date) THEN 1.0 ELSE 0.0 END) AS late_rate")
            ->groupBy('assignee_id')->get()->keyBy('assignee_id');
        $byDept = DB::table('assignments')
            ->where('created_at', '>=', now()->subDays(90))->whereNotNull('department_id')
            ->selectRaw("department_id, avg(CASE WHEN status = 'overdue' OR (status = 'done' AND completed_at::date > due_date) THEN 1.0 ELSE 0.0 END) AS late_rate")
            ->groupBy('department_id')->get()->keyBy('department_id');

        $total = 0;
        DB::table('assignments')->whereIn('status', ['new', 'assigned', 'in_progress'])
            ->select('id', 'assignee_id', 'department_id', 'due_date', 'priority', 'status')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($ml, $byUser, $byDept, &$total) {
                $items = $rows->map(fn ($a) => [
                    'id' => $a->id,
                    'days_left' => (float) today()->diffInDays($a->due_date, false),
                    'priority' => (int) $a->priority,
                    'in_progress' => $a->status === 'in_progress',
                    'assignee_open' => (int) ($byUser[$a->assignee_id]->open_c ?? 0),
                    'assignee_overdue_rate' => round((float) ($byUser[$a->assignee_id]->late_rate ?? 0), 3),
                    'dept_overdue_rate' => round((float) ($byDept[$a->department_id]->late_rate ?? 0), 3),
                ])->all();

                $res = $ml->riskBatch($items);
                foreach ($res['results'] as $r) {
                    DB::table('assignments')->where('id', $r['id'])->update([
                        'risk_score' => $r['probability'], 'risk_factors' => json_encode($r['factors'], JSON_UNESCAPED_UNICODE),
                    ]);
                }
                $total += count($items);
            });

        $this->info("Риск пересчитан: {$total}");

        return self::SUCCESS;
    }
}
