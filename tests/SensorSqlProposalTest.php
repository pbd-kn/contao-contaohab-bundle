<?php

declare(strict_types=1);

use PbdKn\ContaoContaohabBundle\Exception\SensorAiResponseException;
use PbdKn\ContaoContaohabBundle\Service\SensorSqlProposal;
use PbdKn\ContaoContaohabBundle\Service\SensorDayComparison;
require __DIR__.'/../src/Service/SensorDayComparison.php';

require __DIR__.'/../src/Exception/SensorAiResponseException.php';
require __DIR__.'/../src/Service/SensorSqlProposal.php';

$collector = __DIR__.'/../../COH-Sensorcollector/var/www/html/api/coh/sqlquery.php';
if (is_file($collector)) {
    require $collector;
}

$check = static function (bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
};
$valid = "SELECT s.sensorID FROM tl_coh_sensors s WHERE s.sensorID = 'SyrVol'";
$proposal = static fn (array $sql): array => ['sql' => $sql, 'antwort' => 'Vorschau'];
$calls = 0;
$result = SensorSqlProposal::generate(static function (?array $feedback) use (&$calls, $proposal, $check, $valid): array {
    ++$calls;
    $check($calls <= 3, 'Zu viele Versuche');
    if ($calls === 1) {
        $check($feedback === null, 'Erster Versuch');
    } else {
        $check(str_contains($feedback['fehler'], 'Abfrage 2') && isset($feedback['vorheriger_vorschlag']), 'Fehlerkontext');
    }

    return $proposal([$valid, match ($calls) {
        1 => 'SELECT unknown_name',
        2 => 'SELECT SUM(1',
        3 => "SELECT IF(1,IF(0,1,2),CAST(NULL AS CHAR(10))) AS q_value, 'IF(1,2,3)' AS q_text",
    }]);
});
$check($calls === 3 && $result['sql'] === [$valid, "SELECT CASE WHEN 1 THEN CASE WHEN 0 THEN 1 ELSE 2 END ELSE CAST(NULL AS CHAR) END AS q_value, 'IF(1,2,3)' AS q_text"], 'Korrektur');
SensorSqlProposal::validate($result['sql']);
if (function_exists('cohReadQuery')) {
    foreach ($result['sql'] as $sql) cohReadQuery($sql);
}

foreach ([
    ['SELECT 1; SELECT 2'], ['SELECT 1 /* Kommentar */'], ['SELECT @q_x'],
    ['SELECT q_unknown(1)'], ['SELECT * FROM other_table'], ['DELETE FROM tl_coh_sensors'],
    ['SELECT 1 INTO q_table'], ['SELECT 1 FOR UPDATE'], ['SELECT '.str_repeat('1', 16000)],
    ['SELECT '.str_repeat('(', 25).'1'.str_repeat(')', 25)], ['SELECT 1)'], [$valid, 'SELECT IF(1,2)'],
    array_fill(0, 6, $valid), array_fill(0, 5, "SELECT '".str_repeat('ä', 7000)."'"),
] as $queries) {
    $calls = 0;
    try {
        SensorSqlProposal::generate(static function () use (&$calls, $queries, $proposal): array {
            ++$calls;
            return $proposal($queries);
        });
        throw new RuntimeException('Ungültiger Vorschlag freigegeben');
    } catch (SensorAiResponseException) {
        $check($calls === 3, 'Abbruch nach zwei Korrekturen');
    }
}
$calls = 0;
$answer = SensorSqlProposal::generate(static function () use (&$calls, $proposal): array {
    ++$calls;
    return $proposal([]);
});
$check($calls === 1 && !$answer['sql'], 'Rückfrage ohne SQL');
$sql = 'WITH q_agg AS (SELECT q_date, SUM(q_value) AS q_sum FROM q_steps GROUP BY q_date) SELECT q_a.q_date, CASE WHEN COUNT(q_a.q_unit_min) = 0 THEN q_a.q_sum ELSE NULL END AS q_wert FROM q_agg q_a';
try {
    SensorSqlProposal::validate([$sql]);
    throw new RuntimeException('COUNT fasst Tageszeilen zusammen');
} catch (InvalidArgumentException $e) {
    $check(str_contains($e->getMessage(), 'GROUP BY'), 'Aggregatprüfung');
}
SensorSqlProposal::validate([str_replace('COUNT(q_a.q_unit_min) = 0', 'q_a.q_unit_min IS NULL', $sql),
    'SELECT q_date, SUM(q_value) OVER (ORDER BY q_date) AS q_total FROM q_steps',
    "SELECT q_date, q_value FROM q_days UNION ALL SELECT 'Summe', SUM(q_value) FROM q_days"]);
$question = 'Wie lange war die Brennerlaufzeit gestern und vorgestern, jeweils getrennt und in Summe?';
$periods = SensorDayComparison::periods($question, new DateTimeImmutable('2026-12-19 Europe/Berlin'));
$check(array_keys($periods) === ['2026-12-17', '2026-12-18'], 'Kalendertage');
$rows = [];
foreach (['2026-12-17' => '5.8', '2026-12-18' => '5.1', 'Summe' => '10.9'] as $label => $value) {
    $rows[] = ['q_zeitraum' => $label, 'q_wert' => $value, 'q_einheit' => 'h'];
}
$validRows = static fn ($rows) => SensorDayComparison::error($periods, [['rows' => $rows]]) === null;
$check($validRows($rows), 'Laufzeit');
$check(!$validRows([$rows[0]]) && !$validRows([$rows[0], $rows[0], $rows[2]]), 'Fehlende oder doppelte Zeilen');
$rows[2]['q_wert'] = '10.8';
$check(!$validRows($rows), 'Falsche Summe');
$rows[1]['q_wert'] = null;
$check(!$validRows($rows), 'Unbekannter Tag');
$rows[2]['q_wert'] = null;
$check($validRows($rows), 'Unbekannte Summe');
foreach (['2026-03-30' => 23, '2026-10-26' => 25] as $date => $hours) {
    $days = SensorDayComparison::periods($question, new DateTimeImmutable($date.' Europe/Berlin'));
    $day = end($days);
    $check($day['ende'] - $day['start'] === $hours * 3600, 'Zeitumstellung');
}
echo "OK: Vorschau, Korrekturen, Grenzen und Rückfragen. Collector-Abgleich ".(function_exists('cohReadQuery') ? 'aktiv' : 'übersprungen').PHP_EOL;
