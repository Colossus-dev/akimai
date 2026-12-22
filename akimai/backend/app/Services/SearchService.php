<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Гибридный поиск: полнотекстовый (PostgreSQL, ru) + смысловой (pgvector) → слияние по RRF.
 * Права доступа применяются к ОБОИМ каналам: сначала берём кандидатов, затем фильтруем по visibleTo().
 */
class SearchService
{
    private const RRF_K = 60;

    public function __construct(private MlClient $ml)
    {
    }

    /** @return array{items: list<array>, semantic: bool, took_ms: int} */
    public function search(User $user, string $q, array $filters = [], int $limit = 20): array
    {
        $t0 = microtime(true);
        $q = trim($q);

        $visible = fn () => Document::visibleTo($user)
            ->when($filters['department_id'] ?? null, fn ($b, $v) => $b->where('documents.department_id', $v))
            ->when($filters['direction'] ?? null, fn ($b, $v) => $b->where('documents.direction', $v))
            ->when($filters['date_from'] ?? null, fn ($b, $v) => $b->where('documents.doc_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($b, $v) => $b->where('documents.doc_date', '<=', $v));

        // 1) Полнотекст + точный/нечёткий номер и тема
        $text = $visible()
            ->selectRaw(
                "documents.id,
                 ts_rank_cd(search_vector, websearch_to_tsquery('russian', ?)) AS rank,
                 ts_headline('russian', coalesce(subject, '') || '. ' || left(coalesce(ocr_text, ''), 20000),
                    websearch_to_tsquery('russian', ?),
                    'MaxWords=35, MinWords=12, MaxFragments=1, StartSel=[[, StopSel=]]') AS snippet",
                [$q, $q],
            )
            ->where(function ($w) use ($q) {
                $w->whereRaw("search_vector @@ websearch_to_tsquery('russian', ?)", [$q])
                    ->orWhere('documents.number', 'ilike', "%{$q}%")
                    ->orWhere('documents.subject', 'ilike', "%{$q}%");
            })
            ->orderByDesc('rank')->limit(50)->get();

        // 2) Смысловой поиск. Если ML недоступен — честно отдаём только полнотекст.
        $semantic = [];
        $semanticOk = true;
        try {
            $semantic = $this->semanticCandidates($user, $q, $visible);
        } catch (\Throwable $e) {
            $semanticOk = false;
            report($e);
        }

        // 3) Reciprocal Rank Fusion
        $scores = [];
        $meta = [];
        foreach ($text->values() as $i => $row) {
            $scores[$row->id] = ($scores[$row->id] ?? 0) + 1 / (self::RRF_K + $i + 1);
            $meta[$row->id]['matched_by'][] = 'text';
            $meta[$row->id]['snippet'] = $row->snippet;
        }
        foreach (array_values($semantic) as $i => $row) {
            $scores[$row['id']] = ($scores[$row['id']] ?? 0) + 1 / (self::RRF_K + $i + 1);
            $meta[$row['id']]['matched_by'][] = 'semantic';
            $meta[$row['id']]['similarity'] = round(1 - $row['dist'], 3);
            if (empty($meta[$row['id']]['snippet'])) {
                $meta[$row['id']]['snippet'] = $row['content'];
            }
        }
        arsort($scores);
        $ids = array_slice(array_keys($scores), 0, $limit);

        $docs = $ids ? Document::whereIn('id', $ids)->with('department:id,name,slug')->get(Document::listColumns())->keyBy('id') : collect();

        $items = [];
        foreach ($ids as $id) {
            if (! isset($docs[$id])) {
                continue;
            }
            $d = $docs[$id];
            $items[] = [
                'id' => $d->id, 'number' => $d->number, 'subject' => $d->subject, 'sender' => $d->sender,
                'doc_date' => $d->doc_date?->toDateString(), 'status' => $d->status->value, 'topic' => $d->topic,
                'department' => $d->department?->only(['id', 'name']),
                'score' => round($scores[$id], 5),
                'matched_by' => array_values(array_unique($meta[$id]['matched_by'] ?? [])),
                'similarity' => $meta[$id]['similarity'] ?? null,
                'snippet' => mb_substr((string) ($meta[$id]['snippet'] ?? ''), 0, 400),
            ];
        }

        return ['items' => $items, 'semantic' => $semanticOk, 'took_ms' => (int) round((microtime(true) - $t0) * 1000)];
    }

    /** ANN-поиск по HNSW без фильтра (быстро), затем фильтр прав и параметров. */
    private function semanticCandidates(User $user, string $q, \Closure $visible): array
    {
        $vec = Cache::remember('qemb:'.md5($q), 600, fn () => $this->ml->embed([$q], 'query')['vectors'][0]);
        $lit = '['.implode(',', $vec).']';

        $rows = DB::select(
            'SELECT document_id, content, embedding <=> ?::vector AS dist
               FROM document_chunks ORDER BY embedding <=> ?::vector LIMIT 120',
            [$lit, $lit],
        );
        if (! $rows) {
            return [];
        }

        $best = [];
        foreach ($rows as $r) {   // лучший фрагмент на документ
            if (! isset($best[$r->document_id])) {
                $best[$r->document_id] = ['id' => (int) $r->document_id, 'dist' => (float) $r->dist, 'content' => $r->content];
            }
        }
        $allowed = $visible()->whereIn('documents.id', array_keys($best))->pluck('documents.id')->all();
        $allowed = array_flip($allowed);

        $cut = min(0.92, (reset($best)['dist'] ?? 1) + 0.2);   // отсекаем явно далёкие результаты
        $out = array_filter($best, fn ($b) => isset($allowed[$b['id']]) && $b['dist'] <= $cut);
        usort($out, fn ($a, $b) => $a['dist'] <=> $b['dist']);

        return array_slice($out, 0, 50);
    }
}
