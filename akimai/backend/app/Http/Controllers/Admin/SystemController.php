<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MlClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Laravel\Horizon\Contracts\WorkloadRepository;

/** Наблюдаемость для администратора (раздел 12 ТЗ): БД, Redis, хранилище, ML, очереди. */
class SystemController extends Controller
{
    public function __invoke(MlClient $ml)
    {
        $check = function (callable $fn): array {
            $t = microtime(true);
            try {
                $extra = $fn();

                return ['ok' => true, 'ms' => (int) round((microtime(true) - $t) * 1000)] + (is_array($extra) ? $extra : []);
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 160)];
            }
        };

        $queues = [];
        $horizon = 'unknown';
        try {
            $queues = array_map(fn ($w) => ['name' => $w['name'], 'length' => $w['length'], 'wait' => $w['wait'], 'processes' => $w['processes']],
                app(WorkloadRepository::class)->get());
            $masters = app(MasterSupervisorRepository::class)->all();
            $horizon = $masters ? ($masters[0]->status ?? 'running') : 'inactive';
        } catch (\Throwable) {
        }

        return response()->json([
            'database' => $check(fn () => ['version' => DB::selectOne('select version() as v')->v ?? null]),
            'redis' => $check(fn () => Redis::connection()->ping() ? [] : throw new \RuntimeException('no pong')),
            'storage' => $check(fn () => Storage::disk(config('filesystems.default'))->exists('.healthcheck') ? [] : []),
            'ml' => $ml->health(),
            'horizon' => $horizon,
            'queues' => $queues,
            'failed_jobs' => (int) DB::table('failed_jobs')->count(),
            'counts' => (array) DB::selectOne('SELECT (SELECT count(*) FROM documents) AS documents,
                (SELECT count(*) FROM document_chunks) AS chunks, (SELECT count(*) FROM assignments) AS assignments,
                (SELECT count(*) FROM action_logs) AS audit_rows'),
        ]);
    }
}
