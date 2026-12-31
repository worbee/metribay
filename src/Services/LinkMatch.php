<?php

namespace Metribay\Core\Services;

final class LinkMatch
{
    /** @param list<string> $paragraphs
     * @return array{anchor:string, context?:string, language?:string}|null */
    public static function find(array $paragraphs, string $query, string $heading, string $language): ?array
    {
        $exact = preg_quote($query, '~');
        $patterns = [$exact];
        $words = self::words($query);
        // Split a compound only if the destination confirms both parts as words.
        if (mb_strlen($heading) <= 100 && count($words) === 1 && $words[0] === mb_strtolower($query)) {
            $titleWords = self::words($heading);
            foreach ($titleWords as $first) {
                $second = mb_substr($words[0], mb_strlen($first));
                if (mb_strlen($first) >= 4 && mb_strlen($second) >= 4 && str_starts_with($words[0], $first) && in_array($second, $titleWords, true)) {
                    $words = [$first, $second];
                    break;
                }
            }
        }
        // Keep every word. Allow hyphens, common connecting words and a reversed pair.
        if (count($words) >= 2 && count($words) <= 6 && preg_match('/^[\p{L}\p{M}\p{N}\s\p{Pd}]+$/u', $query)) {
            $parts = array_map(fn (string $word): string => $language === 'en' && preg_match('/^[a-z]{5,}$/iD', $word) && ! str_ends_with($word, 's') ? $word.'s?' : $word, $words);
            $gap = '(?:[\s\p{Pd}]+|\s+(?:for|of|für|de|para|per|pour|voor|pro|dla|za|за)\s+)';
            $patterns[] = implode($gap, $parts);
            if (count($parts) === 2) {
                $patterns[] = implode($gap, array_reverse($parts));
            }
        }
        foreach ($patterns as $pattern) {
            foreach ($paragraphs as $paragraph) {
                if (preg_match('~(?<![\p{L}\p{N}])'.$pattern.'(?![\p{L}\p{N}])~iu', $paragraph, $match) === 1) {
                    return ['anchor' => $match[0]];
                }
            }
        }

        // A draft needs a real heading, a supported page language and topic evidence
        // in both the heading and an unlinked paragraph. Never paste the query as copy.
        if ($heading === '' || mb_strlen($heading) > 100 || ! array_key_exists($language, config('metribay.locales', []))) {
            return null;
        }
        $topics = array_filter(self::words($heading), fn (string $word): bool => mb_strlen($word) >= 5 && ! is_numeric($word));
        $shared = array_intersect($topics, $words);
        if ($shared === []) {
            return null;
        }
        foreach ($paragraphs as $paragraph) {
            if (mb_strlen($paragraph) > 300) {
                continue;
            }
            $matches = array_unique(array_intersect($topics, self::words($paragraph)));
            $evidence = array_intersect($matches, $shared);
            if ($evidence !== [] && (count($matches) >= 2 || (count($topics) === 1 && mb_strlen(array_values($evidence)[0]) >= 7))) {
                return ['anchor' => $heading, 'context' => $paragraph, 'language' => $language];
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', mb_strtolower($text), $matches);

        return $matches[0];
    }
}
