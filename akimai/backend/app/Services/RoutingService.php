<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Document;
use App\Models\MlPrediction;
use Illuminate\Support\Facades\DB;

/** Рекомендация отдела и исполнителя. Решение всегда подтверждает сотрудник (принцип AI из ТЗ). */
class RoutingService
{
    public function __construct(private MlClient $ml)
    {
    }

    /** Добавляет к ответу ML id/названия отделов и предлагаемого исполнителя (наименее загруженный). */
    public function enrich(array $cls): array
    {
        $slugs = array_column($cls['department'] ?? [], 'slug');
        $depts = Department::whereIn('slug', $slugs)->get()->keyBy('slug');

        $loads = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->leftJoin(DB::raw("(SELECT assignee_id, count(*) AS c FROM assignments
                                  WHERE status IN ('new','assigned','in_progress','review','overdue')
                                  GROUP BY assignee_id) a"), 'a.assignee_id', '=', 'u.id')
            ->whereIn('u.department_id', $depts->pluck('id'))
            ->where('u.status', 'active')->where('r.slug', 'executor')
            ->select('u.id', 'u.name', 'u.department_id', DB::raw('coalesce(a.c, 0) AS open_count'))
            ->orderBy('open_count')->orderBy('u.id')
            ->get()->groupBy('department_id');

        $cls['department'] = array_map(function ($item) use ($depts, $loads) {
            $d = $depts[$item['slug']] ?? null;
            $best = $d ? ($loads[$d->id][0] ?? null) : null;

            return $item + [
                'id' => $d?->id,
                'name' => $d?->name ?? $item['slug'],
                'manager_id' => $d?->manager_id,
                'suggested_assignee' => $best ? ['id' => $best->id, 'name' => $best->name, 'open_count' => (int) $best->open_count] : null,
            ];
        }, $cls['department'] ?? []);

        return $cls;
    }

    public function store(Document $doc, array $enriched): MlPrediction
    {
        return MlPrediction::create([
            'task' => 'classification',
            'model_version' => $enriched['model_version'] ?? 'unknown',
            'entity_type' => 'document',
            'entity_id' => $doc->id,
            'prediction' => $enriched,
            'confidence' => $enriched['department'][0]['confidence'] ?? null,
        ]);
    }

    /** Последняя рекомендация; при $refresh или её отсутствии — запрос к ML по тексту (или теме). */
    public function suggest(Document $doc, bool $refresh = false): ?array
    {
        $pred = MlPrediction::where(['entity_type' => 'document', 'entity_id' => $doc->id, 'task' => 'classification'])
            ->latest('id')->first();

        if (! $pred || $refresh) {
            $text = trim((string) ($doc->ocr_text ?: $doc->subject));
            if (mb_strlen($text) < 10) {
                return null;
            }
            $pred = $this->store($doc, $this->enrich($this->ml->classify($text)));
        }

        return ['prediction_id' => $pred->id, 'confirmed' => $pred->confirmed_at !== null] + $pred->prediction;
    }
}
