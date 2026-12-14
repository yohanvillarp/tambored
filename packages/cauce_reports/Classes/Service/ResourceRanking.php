<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

final class ResourceRanking
{
    private const GEO_TERMS = ['cauce', 'puerto', 'maldonado', 'madre', 'dios', 'tambopata', 'peru', 'region', 'provincia', 'ciudad'];
    private const COMMON_TERMS = [
        'que', 'con', 'del', 'las', 'los', 'por', 'para', 'como', 'una', 'hay', 'donde',
        'cual', 'cuales', 'quisiera', 'puedo', 'tengo', 'gustaria', 'quiero', 'primera', 'vez',
        'lugar', 'lugares', 'recomienda', 'recomiendas', 'libre', 'disfrutar', 'saber',
    ];
    private const SYNONYMS = [
        'basura' => ['residuo', 'limpieza', 'botadero'],
        'residuo' => ['basura', 'limpieza'],
        'hueco' => ['bache', 'pista', 'via'],
        'bache' => ['hueco', 'pista', 'via'],
        'luz' => ['alumbrado', 'iluminacion', 'poste'],
        'agua' => ['drenaje', 'inundacion', 'lluvia', 'rio'],
        'lluvia' => ['inundacion', 'drenaje', 'riesgo'],
        'tramite' => ['servicio', 'requisito', 'licencia'],
        'reclamo' => ['reporte', 'incidencia', 'denuncia'],
        'queja' => ['reporte', 'incidencia'],
        'gasto' => ['presupuesto', 'ejecucion'],
        'animal' => ['fauna'],
        'naturaleza' => ['bosque', 'biodiversidad', 'conservacion'],
    ];

    /** @return list<string> */
    public static function terms(string $text): array
    {
        $words = explode(' ', self::normalize($text));
        $terms = [];
        foreach ($words as $word) {
            if (mb_strlen($word) < 3 || in_array($word, self::COMMON_TERMS, true)) {
                continue;
            }
            // The same inflection rules apply to queries and indexed content.
            $terms[] = mb_strlen($word) >= 5 ? (preg_replace('/(?:es|s)$/u', '', $word) ?? $word) : $word;
        }
        return array_values(array_unique($terms));
    }

    /** @return list<string> */
    public static function contentTerms(string $query): array
    {
        return array_values(array_diff(self::terms($query), self::terms(implode(' ', self::GEO_TERMS))));
    }

    /** @param list<string> $terms @return list<string> */
    public static function expand(array $terms): array
    {
        $expanded = $terms;
        foreach ($terms as $term) {
            array_push($expanded, ...(self::SYNONYMS[$term] ?? []));
        }
        return array_values(array_unique($expanded));
    }

    /** @param list<string> $terms */
    public static function matches(array $terms, string $text): int
    {
        return count(array_intersect($terms, self::terms($text)));
    }

    /**
     * @param list<array<string, mixed>> $resources
     * @return array{ranked: array, scores: array, manual: array, direct: bool}
     */
    public static function rank(string $query, array $resources): array
    {
        $normalized = self::normalize($query);
        $terms = self::contentTerms($query);
        $related = array_diff(self::expand($terms), $terms);
        $shortTitleQuery = $terms !== [] && count($terms) <= 3
            && substr_count($normalized, ' ') < 4 && !preg_match('/[¿?]/u', $query);
        $scores = [];
        $relevant = [];
        $direct = [];
        foreach ($resources as $resource) {
            $id = $resource['id'];
            $title = $resource['title'];
            $keywords = $resource['keywords'] ?? '';
            $text = $resource['text'] . ' ' . ($resource['index'] ?? '');
            $exact = $normalized !== '' && $normalized === self::normalize($title);
            $titleHits = self::matches($terms, $title);
            $keywordHits = self::matches($terms, $keywords);
            $textHits = self::matches($terms, $text);
            $expandedHits = min(3, self::matches($related, $title . ' ' . $keywords . ' ' . $text));
            $scores[$id] = ($exact ? 100 : 0) + 8 * $titleHits + 4 * $keywordHits + 2 * $textHits + $expandedHits;
            $direct[$id] = $exact || ($shortTitleQuery && $titleHits === count($terms));
            $relevant[$id] = $exact || $titleHits > 0 || $keywordHits > 0
                || $textHits >= ($shortTitleQuery ? 1 : 2);
        }
        usort($resources, static fn (array $a, array $b): int => ($scores[$b['id']] <=> $scores[$a['id']])
            ?: strcmp($a['id'], $b['id']));
        $first = $resources[0]['id'] ?? '';
        $confident = $direct[$first] ?? false;
        $manual = array_values(array_filter(
            $resources,
            static fn (array $resource): bool => ($confident ? $direct : $relevant)[$resource['id']],
        ));
        return ['ranked' => $resources, 'scores' => $scores, 'manual' => array_slice($manual, 0, 5), 'direct' => $confident];
    }

    /** @param list<array<string, mixed>> $ranked @return list<array<string, mixed>> */
    public static function pool(array $ranked, int $limit): array
    {
        $groups = [];
        foreach ($ranked as $resource) {
            $groups[$resource['category']][] = $resource;
        }
        $pool = [];
        // Reserve space for each published resource type, even with zero lexical overlap.
        foreach ([0, 1] as $position) {
            foreach ($groups as $group) {
                if (isset($group[$position]) && count($pool) < $limit) {
                    $resource = $group[$position];
                    $pool[$resource['id']] = $resource;
                }
            }
        }
        foreach ($ranked as $resource) {
            if (count($pool) >= $limit) {
                break;
            }
            $pool[$resource['id']] = $resource;
        }
        return array_values($pool);
    }

    private static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }
}
