<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Клиент внутреннего ML-сервиса (FastAPI). Документы за пределы контура не уходят. */
class MlClient
{
    private function http(int $timeout = 0): PendingRequest
    {
        return Http::baseUrl(config('akimai.ml.url'))
            ->withHeaders(['X-Internal-Token' => (string) config('akimai.ml.token')])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout($timeout ?: config('akimai.ml.timeout'));
    }

    /** OCR + реквизиты + классификация. Повторы делает очередь (backoff), поэтому без retry здесь. */
    public function analyze(string $contents, string $filename): array
    {
        return $this->http(config('akimai.ml.ocr_timeout'))
            ->attach('file', $contents, $filename)
            ->post('/v1/analyze')->throw()->json();
    }

    public function classify(string $text): array
    {
        return $this->http()->retry(2, 200)->post('/v1/classify', ['text' => mb_substr($text, 0, 8000)])->throw()->json();
    }

    /** @return array{model: string, dim: int, vectors: list<list<float>>} */
    public function embed(array $texts, string $kind = 'passage'): array
    {
        return $this->http(60)->retry(2, 300)->post('/v1/embed', ['texts' => array_values($texts), 'kind' => $kind])->throw()->json();
    }

    public function riskBatch(array $items): array
    {
        return $this->http(60)->retry(2, 300)->post('/v1/risk/batch', ['items' => $items])->throw()->json();
    }

    /** Состояние сервиса для страницы «Система» (кэш 10 с, чтобы не нагружать при частом опросе). */
    public function health(): array
    {
        return Cache::remember('ml:health', 10, function () {
            try {
                $r = Http::baseUrl(config('akimai.ml.url'))->connectTimeout(2)->timeout(3)->get('/health');

                return $r->successful() ? ['ok' => true] + $r->json() : ['ok' => false];
            } catch (\Throwable) {
                return ['ok' => false];
            }
        });
    }
}
