<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

use PbdKn\ContaoContaohabBundle\Exception\SensorAiResponseException;

final class SensorSqlProposal
{
    private const MAX_CORRECTIONS = 2;

    /** No database access. Only the final, validated proposal may receive a ticket. */
    public static function generate(callable $request, ?array $feedback = null, int $attempt = 0): array
    {
        for (; $attempt <= self::MAX_CORRECTIONS; ++$attempt) {
            $proposal = $request($feedback);
            $queries = $proposal['sql'];
            if ($queries === []) {
                return $proposal;
            }

            try {
                self::checkBatch($queries);
                foreach ($queries as $index => $sql) {
                    $queries[$index] = self::normalizeProposal($sql);
                }
                self::validate($queries);
                $proposal['sql'] = $queries;
                $proposal['corrections'] = $attempt;

                return $proposal;
            } catch (\InvalidArgumentException $error) {
                $feedback = ['fehler' => $error->getMessage()];
                if (strlen(json_encode($queries, JSON_THROW_ON_ERROR)) <= 16000) {
                    $feedback['vorheriger_vorschlag'] = $queries;
                }
            }
        }

        throw new SensorAiResponseException('Nach zwei Korrekturen liegt kein gültiges Ergebnis vor. Bitte grenze die Frage ein.');
    }

    private static function checkBatch(array $queries): void
    {
        if (!array_is_list($queries) || !$queries || count($queries) > 5) {
            throw new \InvalidArgumentException('Bitte eine bis fünf einzelne Abfragen liefern.');
        }
        foreach ($queries as $sql) {
            if (!is_string($sql) || strlen($sql) > 16000) {
                throw new \InvalidArgumentException('Jede SQL-Abfrage muss ein Text mit höchstens 16000 Bytes sein.');
            }
        }
    }

    public static function validate(array $queries): void
    {
        self::checkBatch($queries);
        if (strlen(json_encode(['sql' => $queries], JSON_THROW_ON_ERROR)) > 100000) {
            throw new \InvalidArgumentException('Gesamte Anfrage zu lang. SQL kürzen.');
        }
        foreach ($queries as $index => $sql) {
            try {
                self::checkQuery($sql);
            } catch (\InvalidArgumentException $error) {
                throw new \InvalidArgumentException(sprintf('Abfrage %d. %s', $index + 1, $error->getMessage()));
            }
        }
    }

    // Mirror cohReadQuery in the collector's api/coh/sqlquery.php. The Raspberry
    // remains authoritative and additionally prepares the SQL in MariaDB.
    private static function checkQuery(string $sql): void
    {
        $sql = trim($sql);
        if (str_ends_with($sql, ';')) {
            $sql = substr($sql, 0, -1);
        }
        $words = explode(' ', 'select union all with as from where join inner left right outer cross on and or not is null between in like distinct group by having order asc desc limit offset case when then else end over partition rows unbounded preceding current row decimal signed unsigned char tl_coh_sensors tl_coh_sensorvalue tl_coh_sensoreinheiten tl_coh_sensortypen id sensorid outputmode sensor tstamp sensorvalue einheit sensortype text s v e t base ende wert einheit_id verbrauch_seit_tagesbeginn gespeicherte_einheit');
        $functions = explode(' ', 'min max avg sum count round abs coalesce nullif ifnull cast lag lead row_number date from_unixtime date_format json_extract json_unquote greatest least');
        if (!preg_match('/\A(?:select|with)\b/i', $sql) || str_contains($sql, '--') || str_contains($sql, '/*')) {
            throw new \InvalidArgumentException('Nur SELECT oder WITH ohne Kommentare verwenden.');
        }
        $pattern = <<<'REGEX'
    ~\G(?:[ \r\n\t]+|'(?:[^'\\\x00]|'')*+'|[a-zA-Z_][a-zA-Z_0-9]*|[0-9]+(?![a-zA-Z_0-9])|[(),.*+/<>=!-])~
    REGEX;
        $depth = 0;
        $tokens = [];
        $previous = '';
        for ($i = 0; $i < strlen($sql); $i += strlen($token)) {
            if (!preg_match($pattern, $sql, $match, 0, $i)) {
                throw new \InvalidArgumentException('Ungültiges Zeichen oder Zeichenkette bei Byteposition '.$i.'. Nur einfache Hochkommas verwenden.');
            }
            $token = strtolower($match[0]);
            if (trim($token) === '') {
                continue;
            }
            if ($token === '(') {
                if (++$depth > 24 || (preg_match('/^[a-z_]/', $previous)
                    && !in_array($previous, $functions, true)
                    && !in_array($previous, ['as','in','over','decimal','where','and','or','not','on','when','then','else','select','from','join','by','having'], true))) {
                    throw new \InvalidArgumentException('Klammer nach '.$previous.' oder Schachtelungstiefe unzulässig.');
                }
            } elseif ($token === ')') {
                if (--$depth < 0) {
                    throw new \InvalidArgumentException('Überzählige schließende Klammer.');
                }
            } elseif (preg_match('/^[a-z_]/', $token) && !in_array($token, $words, true)
                && !in_array($token, $functions, true) && !str_starts_with($token, 'q_')) {
                throw new \InvalidArgumentException('Unzulässiges Wort '.$token.'. Eigene Namen müssen mit q_ beginnen.');
            }
            $tokens[] = $token;
            $previous = $token;
        }
        if ($depth !== 0 || !preg_match('/\bselect\b/i', $sql)) {
            throw new \InvalidArgumentException('Unvollständige Abfrage. SELECT und Klammern prüfen.');
        }
        self::checkAggregates($tokens);
    }

    // Inspect each SELECT independently, including CTEs and UNION branches.
    private static function checkAggregates(array $tokens): void
    {
        $depth = 0;
        $scopes = [];
        $functions = [];
        $aggregateDepth = 0;
        $tokens[] = ';';
        foreach ($tokens as $i => $token) {
            $previous = $tokens[$i - 1] ?? '';
            $next = $tokens[$i + 1] ?? '';
            if ($token === 'select') {
                $scopes[$depth] = ['projection' => true, 'column' => false, 'aggregate' => false, 'grouped' => false, 'base' => $aggregateDepth];
            }
            $key = array_key_last($scopes);
            if ($key !== null && $key === $depth && in_array($token, [')', 'union', ';'], true)) {
                $scope = array_pop($scopes);
                $key = array_key_last($scopes);
                if ($scope['aggregate'] && $scope['column'] && !$scope['grouped']) {
                    throw new \InvalidArgumentException('Aggregat und Einzelspalten ohne GROUP BY. Bereits aggregierte Werte direkt prüfen, etwa q_a.q_unit_min IS NULL statt COUNT(q_a.q_unit_min) = 0.');
                }
            }
            if ($token === '(') {
                $aggregate = in_array($previous, ['count', 'sum', 'avg', 'min', 'max'], true);
                $functions[++$depth] = $aggregate;
                if ($aggregate) ++$aggregateDepth;
            } elseif ($token === ')') {
                if ($functions[$depth--]) {
                    --$aggregateDepth;
                    if ($key !== null && $next !== 'over' && $scopes[$key]['projection']) {
                        $scopes[$key]['aggregate'] = true;
                    }
                }
            } elseif ($key !== null && $key === $depth && $token === 'from') {
                $scopes[$key]['projection'] = false;
            } elseif ($key !== null && $key === $depth && $token === 'group' && $next === 'by') {
                $scopes[$key]['grouped'] = true;
            } elseif ($key !== null && $scopes[$key]['projection'] && $aggregateDepth === $scopes[$key]['base']
                && ($token === '.' && !ctype_digit($previous) || (str_starts_with($token, 'q_') && $previous !== 'as'))) {
                $scopes[$key]['column'] = true;
            }
        }
    }

    private static function normalizeProposal(string $sql): string
    {
        $sql = self::normalizeTimestampAlias($sql);
        // Keep quoted literals intact. Only rewrite the NULL placeholder and
        // three-argument IF expressions before the user reviews the proposal.
        $pattern = <<<'REGEX'
~'(?:(?:'')|[^'])*+'|\bCAST\s*\(\s*NULL\s+AS\s+CHAR\s*\(\s*\d+\s*\)\s*\)|\bIF\s*\(|[(),]|'~i
REGEX;
        if (strlen($sql) > 16000 || !preg_match_all($pattern, $sql, $matches, PREG_OFFSET_CAPTURE)) {
            return $sql;
        }

        $stack = [];
        $result = '';
        $offset = 0;
        foreach ($matches[0] as [$token, $position]) {
            $result .= substr($sql, $offset, $position - $offset);
            $offset = $position + strlen($token);
            if ($token === "'") {
                return $sql;
            }
            if ($token[0] === "'") {
                $result .= $token;
            } elseif ($token === '(') {
                $stack[] = null;
                $result .= '(';
            } elseif ($token === ')') {
                if (!$stack) return $sql;
                $commas = array_pop($stack);
                if ($commas !== null && $commas !== 2) return $sql;
                $result .= $commas === null ? ')' : ' END';
            } elseif ($token === ',') {
                $key = array_key_last($stack);
                $result .= isset($stack[$key]) ? (++$stack[$key] === 1 ? ' THEN ' : ' ELSE ') : ',';
            } elseif (strtoupper($token[0]) === 'I') {
                $stack[] = 0;
                $result .= 'CASE WHEN ';
            } else {
                $result .= 'CAST(NULL AS CHAR)';
            }
        }

        return $stack ? $sql : $result.substr($sql, $offset);
    }

    private static function normalizeTimestampAlias(string $sql): string
    {
        // Only repair the known two-CTE layout, before the user confirms the SQL.
        $projection = 'SELECT q_v.tstamp, CAST(q_v.sensorValue AS DECIMAL(';
        if (!str_starts_with($sql, 'WITH q_base AS ('.$projection)
            || !str_contains($sql, 'q_day AS ('.$projection)
            || substr_count($sql, $projection) !== 2
            || !str_contains($sql, 'SELECT q_tstamp, q_value, q_is_base FROM q_base UNION ALL SELECT q_tstamp, q_value, q_is_base FROM q_day')) {
            return $sql;
        }

        return str_replace($projection, 'SELECT q_v.tstamp AS q_tstamp, CAST(q_v.sensorValue AS DECIMAL(', $sql);
    }
}
