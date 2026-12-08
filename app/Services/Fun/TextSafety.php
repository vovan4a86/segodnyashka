<?php

namespace App\Services\Fun;

/**
 * Проверка ответа ИИ перед показом. При провале используем офлайн-версию.
 * Это страховка поверх промпта: модель может нарушить правила.
 */
class TextSafety
{
    /** Корни слов, которым не место в «развлекательном» тексте. */
    private const FORBIDDEN = [
        'смерт', 'умре', 'умир', 'погиб', 'авари', 'катастроф', 'рак ', 'онколог', 'диагноз', 'болезн',
        'развод', 'измен', 'увольн', 'банкрот', 'долг', 'инвест', 'кредит', 'лекарств', 'таблетк', 'суицид',
        'самоубий', 'убий', 'насили', 'террор', 'война', 'войну', 'войны',
    ];

    /** @return array{ok:bool, reason:?string, text:string} */
    public function check(string $text, int $maxLen): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');

        if ($text === '') {
            return ['ok' => false, 'reason' => 'пустой ответ', 'text' => ''];
        }

        if (mb_strlen($text) < 15) {
            return ['ok' => false, 'reason' => 'слишком короткий ответ', 'text' => $text];
        }

        // Не по-русски (модель ответила на другом языке)?
        $letters = preg_match_all('/\p{L}/u', $text);
        $cyr = preg_match_all('/\p{Cyrillic}/u', $text);
        if ($letters > 0 && $cyr / $letters < 0.6) {
            return ['ok' => false, 'reason' => 'ответ не на русском', 'text' => $text];
        }

        $lower = mb_strtolower($text).' ';
        foreach (self::FORBIDDEN as $stem) {
            if (str_contains($lower, $stem)) {
                return ['ok' => false, 'reason' => 'нежелательная тема', 'text' => $text];
            }
        }

        if (mb_strlen($text) > $maxLen) {
            // Режем по границе предложения, а не посреди слова.
            $cut = mb_substr($text, 0, $maxLen);
            $pos = max(mb_strrpos($cut, '.') ?: 0, mb_strrpos($cut, '!') ?: 0, mb_strrpos($cut, '?') ?: 0);
            $text = $pos > 40 ? mb_substr($cut, 0, $pos + 1) : rtrim($cut, " ,;:-").'…';
        }

        return ['ok' => true, 'reason' => null, 'text' => $text];
    }
}
