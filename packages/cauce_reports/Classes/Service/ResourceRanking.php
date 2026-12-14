<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

final class ResourceRanking
{
    private const STOP_WORDS = [
        'a', 'al', 'ante', 'bajo', 'como', 'con', 'contra', 'cual', 'cuales', 'cuando',
        'de', 'del', 'desde', 'donde', 'el', 'ella', 'en', 'entre', 'es', 'esta', 'este',
        'hacia', 'hasta', 'la', 'las', 'le', 'lo', 'los', 'me', 'mi', 'mis', 'nos', 'o',
        'para', 'por', 'que', 'quien', 'se', 'segun', 'ser', 'si', 'sin', 'sobre', 'su',
        'sus', 'te', 'tu', 'un', 'una', 'unas', 'unos', 'y', 'yo',
        'hay', 'puedo', 'puede', 'podria', 'quiero', 'quisiera', 'necesito', 'gustaria',
    ];

    private const FIELD_WEIGHTS = ['title' => 3.0, 'headings' => 2.0, 'keywords' => 1.5, 'body' => 1.0, 'actions' => 1.5];
    private const TERM_SATURATION = 1.2;
    private const MAX_PASSAGE_CANDIDATES = 24;
    private const LENGTH_NORMALIZATION = 0.75;

    // Retrieval for Meta may use weaker evidence than results presented directly.
    private const MIN_RESULT_COVERAGE = 0.30;
    private const MIN_DISTINCTIVE_COVERAGE = 0.25;
    private const DIRECT_COVERAGE = 0.80;
    private const DIRECT_MARGIN = 0.25;
    private const ACTION_COVERAGE = 0.50;

    /** @return list<string> */
    public static function terms(string $text): array
    {
        return array_values(array_unique(self::tokens($text)));
    }

    /** @param list<string> $terms */
    public static function matches(array $terms, string $text): int
    {
        return count(array_intersect($terms, self::terms($text)));
    }

    /**
     * BM25F over the resources in the requested scope. Fragments with the same
     * destination share a document for IDF and compete for one result.
     *
     * @param list<array<string, mixed>> $resources
     * @return array{ranked: array, scores: array, coverage: array, manual: array, direct: bool, directAction: bool, intentResolved: bool}
     */
    public static function rank(string $query, array $resources, int $limit = 5): array
    {
        $queryTerms = self::terms($query);
        $indexedTerms = [];
        foreach ($resources as $resource) {
            foreach (self::terms($resource['title'] . ' ' . ($resource['headings'] ?? '') . ' ' . ($resource['keywords'] ?? '')) as $term) {
                $indexedTerms[$term] = true;
            }
        }
        $queryTerms = self::correctTerms($queryTerms, $indexedTerms);
        $queryVocabulary = array_fill_keys($queryTerms, true);
        $intent = self::intent($queryTerms);
        $normalized = self::normalize($query);
        $informational = preg_match('/\b(que es|que significa|como funciona|requisitos?|costos?|tasas?|plazos?|normativa|horarios?|documentacion)\b/', $normalized) === 1;
        $indexed = [];
        $documents = [];
        $totalLengths = array_fill_keys(array_keys(self::FIELD_WEIGHTS), 0);
        foreach ($resources as $resource) {
            $group = $resource['group'] ?? $resource['id'];
            $fields = [
                'title' => $resource['title'],
                'headings' => $resource['headings'] ?? '',
                'keywords' => $resource['keywords'] ?? '',
                'body' => $resource['index'] ?? $resource['text'],
                'actions' => $informational ? '' : ($resource['actions'] ?? ''),
            ];
            $tokens = array_map(self::tokens(...), $fields);
            $counts = array_map(array_count_values(...), $tokens);
            $lengths = array_map('array_sum', $counts);
            $documents[$group] ??= [];
            foreach ($counts as $field => $frequency) {
                $totalLengths[$field] += $lengths[$field];
                $documents[$group] += array_intersect_key($frequency, $queryVocabulary);
            }
            $indexed[] = [$resource, $counts, $lengths, $tokens];
        }

        $frequencies = self::documentFrequencies($queryTerms, $documents);
        $weights = self::inverseFrequencies($frequencies, count($documents));
        $totalWeight = array_sum($weights);
        $actionWeights = $weights;
        $actionWeight = array_sum($actionWeights);
        $knownTerms = array_values(array_filter($queryTerms, static fn (string $term): bool => $frequencies[$term] > 0));
        $pairs = [];
        for ($i = 1; $i < count($knownTerms); $i++) {
            $previous = $knownTerms[$i - 1];
            $next = $knownTerms[$i];
            $pairs[$previous . ' ' . $next] = min($weights[$previous], $weights[$next]);
        }
        $averages = array_map(
            static fn (int $length): float => max(1.0, $length / max(1, count($indexed))),
            $totalLengths,
        );
        $scores = [];
        $coverage = [];
        $exact = [];
        $matched = [];
        $distinctive = [];
        $actionTopics = [];
        $actionMatches = [];
        $intentMatches = [];

        foreach ($indexed as [$resource, $counts, $lengths, $tokens]) {
            $id = $resource['id'];
            $exact[$id] = $normalized !== '' && in_array($normalized, array_map(
                self::normalize(...), [$resource['title'], ...($resource['aliases'] ?? [])],
            ), true);
            $intentMatches[$id] = self::intentMatch($intent, $resource, $counts, $queryVocabulary);
            $score = 0.0;
            $coveredWeight = 0.0;
            $matched[$id] = 0;
            $distinctive[$id] = false;
            $actionTopics[$id] = 0;
            $actionCoveredWeight = 0.0;
            $toolActions = array_intersect_key($counts['actions'], $queryVocabulary);
            foreach ($weights as $term => $weight) {
                $frequency = 0.0;
                foreach (self::FIELD_WEIGHTS as $field => $fieldWeight) {
                    if (isset($counts[$field][$term])) {
                        $normalization = 1 - self::LENGTH_NORMALIZATION + self::LENGTH_NORMALIZATION * $lengths[$field] / $averages[$field];
                        $frequency += $fieldWeight * $counts[$field][$term] / $normalization;
                    }
                }
                if ($frequency > 0) {
                    $matched[$id]++;
                    if ($toolActions !== [] && isset($actionWeights[$term])) {
                        $actionCoveredWeight += $weight;
                        if (!isset($counts['actions'][$term])) {
                            $actionTopics[$id]++;
                        }
                    }
                    $distinctive[$id] = $distinctive[$id] || ($frequencies[$term] === 1
                        && (isset($counts['title'][$term]) || isset($counts['headings'][$term]) || isset($counts['keywords'][$term])));
                    $coveredWeight += $weight;
                    $score += $weight * (self::TERM_SATURATION + 1) * $frequency / (self::TERM_SATURATION + $frequency);
                }
            }
            $proximity = self::proximity($tokens, $pairs);
            $distinctive[$id] = $distinctive[$id] || $proximity > 0;
            $coverage[$id] = $totalWeight > 0 ? $coveredWeight / $totalWeight : 0.0;
            $scores[$id] = ($score + $proximity) * $coverage[$id] * ($intentMatches[$id] === 1 ? 1.25 : 1);
            $actionMatches[$id] = $actionTopics[$id] > 0 && $actionCoveredWeight >= self::ACTION_COVERAGE * $actionWeight;
        }

        usort($resources, static fn (array $a, array $b): int => ($exact[$b['id']] <=> $exact[$a['id']])
            ?: (($intentMatches[$b['id']] === 2) <=> ($intentMatches[$a['id']] === 2))
            ?: ($actionMatches[$b['id']] <=> $actionMatches[$a['id']])
            ?: ($scores[$b['id']] <=> $scores[$a['id']]));
        $groups = [];
        foreach ($resources as $resource) {
            $groups[$resource['group'] ?? $resource['id']] ??= $resource;
        }
        $ranked = array_values($groups);
        $first = $ranked[0]['id'] ?? '';
        $second = $ranked[1]['id'] ?? '';
        $relation = $ranked[0]['related'] ?? null;
        $exactDestination = $exact[$first] ?? false;
        foreach ($ranked as $match) {
            if (!$exact[$match['id']]) {
                break;
            }
            if ($match['id'] !== $first && ($relation === null || ($match['related'] ?? null) !== $relation)) {
                $exactDestination = false;
                break;
            }
        }
        $margin = ($scores[$first] ?? 0) > 0 ? 1 - ($scores[$second] ?? 0) / $scores[$first] : 0;
        $directAction = !$exactDestination && ($actionMatches[$first] ?? false) && ($actionTopics[$first] ?? 0) >= 2
            && (!($actionMatches[$second] ?? false) || $margin >= self::DIRECT_MARGIN);
        $intentResolved = ($intentMatches[$first] ?? 0) === 2 && ($intentMatches[$second] ?? 0) !== 2;
        $direct = $exactDestination || $directAction || $intentResolved || (!($exact[$first] ?? false)
            && ($matched[$first] ?? 0) >= 2 && $coverage[$first] >= self::DIRECT_COVERAGE
            && $margin >= self::DIRECT_MARGIN);

        $topicWeights = $directAction
            ? array_diff_key($actionWeights, array_flip(self::terms($ranked[0]['actions'])))
            : [];
        $alternativeThreshold = self::ACTION_COVERAGE * array_sum($topicWeights);
        $manual = array_values(array_filter($ranked, static function (array $resource) use ($direct, $directAction, $exactDestination, $relation, $first, $exact, $coverage, $matched, $queryTerms, $distinctive, $topicWeights, $alternativeThreshold, $intentMatches, $intentResolved): bool {
            $id = $resource['id'];
            if ($intentResolved) {
                return $id === $first || ($coverage[$id] >= self::DIRECT_COVERAGE && $matched[$id] >= 2 && $distinctive[$id]);
            }
            if ($direct && !$directAction) {
                return $id === $first || ($exactDestination && $relation !== null && ($resource['related'] ?? null) === $relation);
            }
            if ($directAction && in_array($resource['category'], ['Trámite', 'Publicación', 'Documento'], true)) {
                $description = $resource['title'] . ' ' . ($resource['headings'] ?? '') . ' ' . ($resource['keywords'] ?? '');
                if (array_sum(array_intersect_key($topicWeights, array_flip(self::terms($description)))) >= $alternativeThreshold) {
                    return true;
                }
            }
            return ($directAction && $id === $first) || $exact[$id] || ($coverage[$id] >= self::MIN_RESULT_COVERAGE
                && $matched[$id] >= min(2, count($queryTerms)) && ($distinctive[$id] || isset($resource['page']) || $coverage[$id] >= self::DIRECT_COVERAGE))
                || ($distinctive[$id] && $coverage[$id] >= self::MIN_DISTINCTIVE_COVERAGE);
        }));
        return [
            'ranked' => $ranked, 'scores' => $scores, 'coverage' => $coverage, 'manual' => array_slice($manual, 0, max(1, $limit)),
            'direct' => $direct, 'directAction' => $directAction, 'intentResolved' => $intentResolved,
        ];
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

    public static function passage(string $query, string $text): ?string
    {
        $terms = self::terms($query);
        if ($terms === []) {
            return null;
        }
        $words = preg_split('/\s+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $shortlist = new \SplPriorityQueue();
        // Keep windows with the broadest lexical support before scoring them in full.
        for ($start = 0, $length = count($words); $start < $length; $start += 15) {
            $fragment = implode(' ', array_slice($words, $start, 30));
            $matched = self::matches($terms, $fragment);
            if ($matched > 0) {
                $shortlist->insert($fragment, [-$matched, $start]);
                if ($shortlist->count() > self::MAX_PASSAGE_CANDIDATES) {
                    $shortlist->extract();
                }
            }
            if ($start + 30 >= $length) {
                break;
            }
        }
        $windows = [];
        while (!$shortlist->isEmpty()) {
            $windows[] = ['id' => 'window-' . count($windows), 'title' => '', 'text' => $shortlist->extract()];
        }
        return self::rank($query, array_reverse($windows))['ranked'][0]['text'] ?? null;
    }

    /** @param array<string, true> $vocabulary */
    private static function correctTerms(array $terms, array $vocabulary): array
    {
        foreach ($terms as &$term) {
            if (strlen($term) < 5 || ctype_digit($term) || isset($vocabulary[$term])) {
                continue;
            }
            $matches = [];
            foreach ($vocabulary as $candidate => $_) {
                $candidate = (string)$candidate;
                if (abs(strlen($candidate) - strlen($term)) > 1 || ($candidate[0] !== $term[0] && $candidate[0] !== $term[1])) {
                    continue;
                }
                $distance = levenshtein($term, $candidate);
                if ($distance === 1 || ($distance === 2 && self::adjacentSwap($term, $candidate))) {
                    $matches[] = $candidate;
                    if (count($matches) > 1) {
                        break;
                    }
                }
            }
            if (count($matches) === 1) {
                $term = $matches[0];
            }
        }
        unset($term);
        return array_values(array_unique($terms));
    }

    private static function adjacentSwap(string $term, string $candidate): bool
    {
        if (strlen($term) !== strlen($candidate)) {
            return false;
        }
        $i = strspn($term ^ $candidate, "\0");
        return $i + 1 < strlen($term)
            && substr_replace($term, $term[$i + 1] . $term[$i], $i, 2) === $candidate;
    }

    /** @param list<string> $terms */
    private static function intent(array $terms): string
    {
        $has = static fn (string $words): bool => array_intersect($terms, self::terms($words)) !== [];
        if (($has('empresa sociedad negocio juridica') && $has('constituir constitucion constituirla incorporar inscribir registrar sunarp'))
            || $has('ruc sunat')) {
            return 'formalization';
        }
        $commercial = $has('negocio tienda bodega local comercio establecimiento empresa emprendimiento');
        $otherPermit = $has('edificacion obra construccion vivienda ambiental sanitario conducir');
        if (($has('licencia') && ($has('funcionamiento') || (!$otherPermit && ($commercial || $has('municipal')))))
            || ($commercial && $has('abrir iniciar montar poner instalar apertura'))) {
            return 'business_operation';
        }
        return match (true) {
            $has('reporte reportar bache incidencia luminaria inundacion') => 'cases',
            $has('estadistica indicador presupuesto informe pdf documento') => 'documents',
            $has('lago collpa reserva mirador visitar atractivo excursion recorrer') => 'attractions',
            default => '',
        };
    }

    private static function intentMatch(string $intent, array $resource, array $counts, array $query): int
    {
        $metadata = $counts['title'] + $counts['keywords'] + $counts['headings'];
        $matches = array_intersect_key($metadata, $query) !== [];
        $type = $resource['category'] ?? '';
        if ($intent === 'business_operation' && $type === 'Trámite'
            && array_intersect(self::terms('licencia autorizacion permiso'), array_keys($counts['title'])) !== []
            && array_intersect(self::terms('negocio tienda bodega local comercio establecimiento empresa funcionamiento'), array_keys($metadata)) !== []) {
            return 2;
        }
        return $matches && match ($intent) {
            'cases' => in_array($type, ['Incidencia', 'Herramienta', 'Trámite'], true),
            'documents' => $type === 'Documento',
            'attractions' => $type === 'Atractivo',
            default => false,
        } ? 1 : 0;
    }

    /** Keep commercial operating permits separate from constitution or tax registration. */
    public static function isFormalizationQuery(string $query): bool
    {
        return self::intent(self::terms($query)) === 'formalization';
    }

    public static function supportsFormalization(array $resource): bool
    {
        return self::matches(self::terms('constitucion constituir sunarp sunat ruc'), $resource['title'] . ' ' . ($resource['keywords'] ?? '')) > 0;
    }

    private static function documentFrequencies(array $terms, array $documents): array
    {
        $frequency = array_fill_keys($terms, 0);
        foreach ($documents as $termsInDocument) {
            foreach (array_keys($termsInDocument) as $term) {
                $frequency[$term]++;
            }
        }
        return $frequency;
    }

    private static function inverseFrequencies(array $frequencies, int $size): array
    {
        $known = array_map(
            static fn (int $frequency): float => log1p(($size - $frequency + 0.5) / ($frequency + 0.5)),
            array_filter($frequencies),
        );
        // A word absent from the corpus cannot supply evidence. Keep it in the coverage
        // denominator with neutral weight instead of treating it as the rarest useful term.
        $neutral = $known === [] ? 1.0 : array_sum($known) / count($known);
        return $known + array_fill_keys(array_keys($frequencies), $neutral);
    }

    private static function proximity(array $fields, array $pairs): float
    {
        if ($pairs === []) {
            return 0.0;
        }
        $best = 0.0;
        foreach ($fields as $tokens) {
            for ($i = 1, $length = count($tokens); $i < $length; $i++) {
                $best = max($best, $pairs[$tokens[$i - 1] . ' ' . $tokens[$i]] ?? 0.0);
            }
        }
        return $best;
    }

    private static function tokens(string $text): array
    {
        $tokens = [];
        foreach (explode(' ', self::normalize($text)) as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            // Use the same stem for -es plurals of words ending in a consonant or an unstressed e.
            if (mb_strlen($word) >= 4) {
                $word = preg_replace('/([lnrd])es?$/u', '$1', $word) ?? $word;
                $word = preg_replace('/([aeiou])s$/u', '$1', $word) ?? $word;
            }
            $tokens[] = $word;
        }
        return $tokens;
    }

    private static function normalize(string $text): string
    {
        $text = \Normalizer::normalize($text) ?: $text;
        $text = strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }
}
