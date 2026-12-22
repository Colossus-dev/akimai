<?php

namespace App\Services;

class TextChunker
{
    /** Делит текст на перекрывающиеся фрагменты для эмбеддингов, стараясь резать по границе предложения/слова. */
    public static function split(string $text, int $size = 900, int $overlap = 150, int $max = 200): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return [];
        }

        $len = mb_strlen($text);
        $pos = 0;
        $chunks = [];
        while ($pos < $len && count($chunks) < $max) {
            $end = min($len, $pos + $size);
            if ($end < $len) {
                $window = mb_substr($text, $pos, $size);
                $dot = mb_strrpos($window, '. ');
                $space = mb_strrpos($window, ' ');
                $cut = max($dot !== false ? $dot + 1 : 0, $space !== false ? $space : 0);
                if ($cut > $size * 0.5) {
                    $end = $pos + $cut;
                }
            }
            $piece = trim(mb_substr($text, $pos, $end - $pos));
            if ($piece !== '') {
                $chunks[] = $piece;
            }
            if ($end >= $len) {
                break;
            }
            $pos = max($end - $overlap, $pos + 1);
        }

        return $chunks;
    }
}
