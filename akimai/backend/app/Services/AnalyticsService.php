<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Сводка руководителя. Кэшируется на 60 с: тысячи обновлений дашборда = один набор SQL в минуту. */
class AnalyticsService
{
    private const OPEN = "'new','assigned','in_progress','review','overdue'";

    public function summary(): array
    {
        return Cache::remember('analytics:summary:v1', 60, fn () => $this->compute() + ['generated_at' => now()->toIso8601String()]);
    }

    private function rows(string $sql): array
    {
        return array_map(fn ($r) => array_map(fn ($v) => is_numeric($v) ? $v + 0 : $v, (array) $r), DB::select($sql));
    }

    private function compute(): array
    {
        $open = self::OPEN;

        $kpi = (array) DB::selectOne("
            SELECT
              (SELECT count(*) FROM documents WHERE created_at >= date_trunc('month', now())) AS docs_month,
              (SELECT count(*) FROM assignments WHERE status IN ($open)) AS active,
              (SELECT count(*) FROM assignments WHERE status = 'overdue') AS overdue,
              (SELECT round(100.0 * count(*) FILTER (WHERE completed_at::date <= due_date) / NULLIF(count(*), 0), 1)
                 FROM assignments WHERE status = 'done' AND completed_at >= now() - interval '90 days') AS on_time_rate,
              (SELECT round((avg(extract(epoch FROM registered_at - created_at)) / 60)::numeric, 1)
                 FROM documents WHERE registered_at >= now() - interval '30 days') AS avg_registration_min,
              (SELECT round(100.0 * count(*) FILTER (WHERE is_correct) / NULLIF(count(*), 0), 1)
                 FROM ml_predictions WHERE task = 'classification' AND confirmed_at >= now() - interval '90 days') AS ai_accept_rate,
              (SELECT count(*) FROM ml_predictions
                 WHERE task = 'classification' AND is_correct = false AND confirmed_at >= now() - interval '30 days') AS routing_corrections,
              (SELECT count(*) FROM documents WHERE status IN ('recognizing', 'awaiting_confirmation')) AS pending_registration
        ");
        $kpi = array_map(fn ($v) => $v === null ? null : $v + 0, $kpi);

        return [
            'kpi' => $kpi,
            'status_counts' => DB::table('assignments')->selectRaw('status, count(*) AS c')->groupBy('status')->pluck('c', 'status'),
            'overdue_by_department' => $this->rows("
                SELECT d.id, d.name,
                       count(a.id) FILTER (WHERE a.status = 'overdue') AS overdue,
                       count(a.id) FILTER (WHERE a.status IN ($open)) AS active
                FROM departments d JOIN assignments a ON a.department_id = d.id
                GROUP BY d.id, d.name ORDER BY overdue DESC, active DESC LIMIT 12"),
            'workload' => $this->rows("
                SELECT u.id, u.name, d.name AS department,
                       count(*) AS active, count(*) FILTER (WHERE a.status = 'overdue') AS overdue
                FROM assignments a JOIN users u ON u.id = a.assignee_id LEFT JOIN departments d ON d.id = u.department_id
                WHERE a.status IN ($open) GROUP BY u.id, u.name, d.name ORDER BY active DESC, overdue DESC LIMIT 8"),
            'dynamics' => $this->rows("
                WITH days AS (SELECT generate_series((current_date - 29)::timestamp, current_date::timestamp, interval '1 day') AS day),
                     reg AS (SELECT created_at::date AS day, count(*) AS c FROM documents
                             WHERE created_at >= current_date - 29 GROUP BY 1),
                     done AS (SELECT completed_at::date AS day, count(*) AS c FROM assignments
                              WHERE status = 'done' AND completed_at >= current_date - 29 GROUP BY 1)
                SELECT to_char(d.day, 'DD.MM') AS day, coalesce(reg.c, 0) AS registered, coalesce(done.c, 0) AS completed
                FROM days d LEFT JOIN reg ON reg.day = d.day::date LEFT JOIN done ON done.day = d.day::date ORDER BY d.day"),
            'top_topics' => $this->rows("
                SELECT topic, count(*) AS c FROM documents
                WHERE topic IS NOT NULL AND created_at >= now() - interval '30 days'
                GROUP BY topic ORDER BY c DESC LIMIT 8"),
            'risk_top' => $this->rows("
                SELECT a.id, a.due_date, a.risk_score, a.risk_factors, a.priority, doc.id AS document_id, doc.number, doc.subject,
                       u.name AS assignee, d.name AS department
                FROM assignments a
                JOIN documents doc ON doc.id = a.document_id
                JOIN users u ON u.id = a.assignee_id
                LEFT JOIN departments d ON d.id = a.department_id
                WHERE a.status IN ('new', 'assigned', 'in_progress') AND a.risk_score IS NOT NULL
                ORDER BY a.risk_score DESC LIMIT 8"),
        ];
    }
}
