<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Проверка загружаемых файлов в ClamAV (протокол INSTREAM). Если включена, но недоступна — отказываем (fail-closed). */
class AntivirusScanner
{
    public function assertClean(string $path): void
    {
        $cfg = config('akimai.clamav');
        if (! $cfg['enabled']) {
            return;
        }

        $sock = @stream_socket_client("tcp://{$cfg['host']}:{$cfg['port']}", $errno, $err, 5);
        if (! $sock) {
            throw new RuntimeException('Антивирусная проверка недоступна, файл не принят.');
        }
        stream_set_timeout($sock, 60);
        fwrite($sock, "zINSTREAM\0");
        $h = fopen($path, 'rb');
        while (! feof($h)) {
            $chunk = fread($h, 8192);
            if ($chunk === '' || $chunk === false) {
                break;
            }
            fwrite($sock, pack('N', strlen($chunk)).$chunk);
        }
        fclose($h);
        fwrite($sock, pack('N', 0));
        $resp = (string) stream_get_contents($sock);
        fclose($sock);

        if (str_contains($resp, 'FOUND')) {
            throw ValidationException::withMessages(['file' => 'Файл отклонён антивирусом.']);
        }
        if (! str_contains($resp, 'OK')) {
            throw new RuntimeException('Антивирус вернул ошибку: '.trim($resp));
        }
    }
}
