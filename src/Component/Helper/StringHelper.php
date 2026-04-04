<?php

namespace Engine\Component\Helper;

class StringHelper
{
    /**
     * Форматирование предложения - все первые буквы слов заглавные, остальные строчные
     * Разбивка по пробелам в предложении
     *
     * @param string $sentence
     *
     * @return string
     */
    static function capitalizeFirstLetters(string $sentence): string
    {
        $words = preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false) {
            return '';
        }

        $result = array_map(function (string $w): string {
            $lower = mb_strtolower($w, 'UTF-8');
            $first = mb_substr($lower, 0, 1, 'UTF-8');
            $rest  = mb_substr($lower, 1, null, 'UTF-8');
            return ($first !== '' ? mb_strtoupper($first, 'UTF-8') : '') . ($rest ?? '');
        }, $words);

        return implode(' ', $result);
    }

    /**
     * @param string $sentence
     *
     * @return string
     */
    static function kebabCaseToCamelCase(string $sentence): string
    {
        $words = explode('-', trim($sentence));

        if (empty($words)) {
            return '';
        }

        $finalSentence = [];
        foreach ($words as $word) {
            $finalSentence[] = ucfirst(strtolower($word));
        }

        return implode($finalSentence);
    }
}
