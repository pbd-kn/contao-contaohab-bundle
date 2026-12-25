<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use PbdKn\ContaoContaohabBundle\Controller\ContentElement\CohAktuellKi;
use PbdKn\ContaoContaohabBundle\Exception\SensorAiResponseException;
use PbdKn\ContaoContaohabBundle\Service\RaspberrySensorApiClient;
use PbdKn\ContaoContaohabBundle\Service\SensorHistoryEvaluation as Evaluation;
use PbdKn\ContaoContaohabBundle\Service\SensorHistoryPlan as Plan;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\RequestStack;

// Run with php tests/SensorHistoryEvaluationTest.php /path/to/contao/vendor/autoload.php
require $argv[1] ?? __DIR__.'/../vendor/autoload.php';
date_default_timezone_set('Europe/Berlin');
$checks = 0;
$check = static function (bool $ok, string $reason) use (&$checks): void {
    if (!$ok) throw new RuntimeException($reason);
    ++$checks;
};
$reject = static function (callable $call, string $reason) use ($check): void {
    try {
        $call();
    } catch (InvalidArgumentException|RuntimeException $error) {
        if (!$error instanceof SensorAiResponseException && !$error instanceof InvalidArgumentException
            && !str_contains($error->getMessage(), 'Unerwartete Sensor-ID')) throw $error;
        $check(true, $reason);
        return;
    }
    throw new RuntimeException('Fälschlich akzeptiert: '.$reason);
};
$now = new DateTimeImmutable('2026-12-19 17:00');
$db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
$db->executeStatement('CREATE TABLE tl_coh_sensors (sensorID TEXT, sensorTitle TEXT, sensorEinheit TEXT, sensorValueType TEXT, outputMode TEXT, isHistory TEXT, sensorComment TEXT, sensorActive TEXT)');
$catalog = [];
foreach ([
    ['new.meter', 'Zähler', 'counter', 'float', '1'],
    ['new.temp', 'Raumtemperatur', 'absolute', 'float', '1'],
    ['new.state', 'Tür', 'absolute', 'text', '1'],
    ['new.live', 'Aktuelle Leistung', 'absolute', 'int', ''],
] as [$id, $title, $mode, $type, $history]) {
    $sensor = ['sensorID' => $id, 'sensorTitle' => $title, 'sensorEinheit' => '', 'sensorValueType' => $type,
        'outputMode' => $mode, 'isHistory' => $history, 'sensorComment' => '', 'sensorActive' => '1'];
    $db->insert('tl_coh_sensors', $sensor);
    $catalog[] = $sensor;
}
$day = strtotime('2026-12-17');
$point = static fn ($id, $time, $value, $unit) => [
    'sensorID' => $id, 'tstamp' => $time, 'sensorValue' => $value,
    'sensorEinheit' => $unit, 'outputMode' => $id === 'new.meter' ? 'counter' : 'absolute',
];
$data = [
    'new.meter' => [
        $point('new.meter', $day, 100, 'l'),
        $point('new.meter', $day + 60, 110, 'l'),
        $point('new.meter', $day + 86400, 115, 'l'),
        $point('new.meter', $day + 90000, 2, 'l'),
        $point('new.meter', $day + 172800, 4, 'l'),
    ],
    'new.temp' => [
        $point('new.temp', $day, -2, '°C'), $point('new.temp', $day + 3600, 0, '°C'),
        $point('new.temp', $day + 86400, 5, '°C'), $point('new.temp', $day + 172800, 99, '°C'),
    ],
    'new.state' => [$point('new.state', $day + 3600, 'offen', '')],
    'new.live' => [$point('new.live', $day, 120, 'W')],
];
$http = new MockHttpClient(static function ($method, $url, $options) use (&$data, $check) {
    if ($method === 'POST') {
        $sql = json_decode($options['body'], true)['sql'][0];
        $check((bool) preg_match("/s.sensorID = '([^']+)' AND v.tstamp <= ([0-9]+) ORDER BY v.tstamp DESC LIMIT 2$/", $sql, $m), 'Zeitpunktabfrage');
        $rows = [];
        foreach (array_reverse($data[$m[1]]) as $row) {
            if ($row['tstamp'] <= (int) $m[2]) $rows[] = $row + ['q_einheit' => $row['sensorEinheit']];
        }
        return new MockResponse(json_encode(['ok' => true, 'results' => [['rows' => array_slice($rows, 0, 2)]]]));
    }
    parse_str(parse_url($url, PHP_URL_QUERY), $q);
    if (isset($q['latest'])) {
        $rows = [];
        foreach (explode(',', $q['sensorIDs']) as $id) {
            if (!empty($data[$id])) $rows[] = end($data[$id]);
        }
    } else {
        $rows = $data[$q['sensorIDs']];
        $check($q['maxPoints'] === '0', 'Keine Chartmittelwerte');
        $rows = array_slice(array_values(array_filter($rows, static fn ($r) => $r['tstamp'] >= $q['from'] && $r['tstamp'] < $q['to'])), 0, 20000);
    }

    return new MockResponse(json_encode(['ok' => true, 'rows' => $rows]));
});
$api = new RaspberrySensorApiClient($http, ['raspberryApiBaseUrl' => 'https://test.invalid', 'raspberryApiToken' => 'test']);
$spec = static fn ($id, $ops, $group = 'none', $total = false, $start = '2026-12-17', $end = '2026-12-19') => [
    'sensorID' => $id, 'operations' => $ops, 'periods' => [['start' => $start, 'end' => $end]], 'group' => $group, 'total' => $total,
];
$meter = $spec('new.meter', ['delta'], 'day', true);
$temp = $spec('new.temp', ['min', 'max', 'avg', 'count'], 'day');
$live = array_replace($spec('new.live', ['latest']), ['periods' => []]);
$cases = [
    'Gestern und vorgestern je Tag und in Summe?' => [[$meter], [[15.0, 4.0, 19.0]]],
    'Was zeigt der Zähler am 17. und 18.12. getrennt und zusammen?' => [[$meter], [[15.0, 4.0, 19.0]]],
    'Temperatur je Tag und Zustand der Tür?' => [[$temp, $spec('new.state', ['last'])], [[-2.0, 0.0, -1.0, 2, 5.0, 5.0, 5.0, 1], ['offen']]],
    'Temperatur am 17.12. bis 12 Uhr zuletzt?' => [[$spec('new.temp', ['asof'], 'none', false, '2026-12-17 12:00', '')], [[0]]],
    'Welche Leistung liegt jetzt an?' => [[$live], [[120]]],
    'Unbekannter Sensor?' => [[], []],
];
// Replay structured model responses. No network or API credentials are used.
$ai = new MockHttpClient(static function ($method, $url, $options) use ($cases, $check) {
    $body = json_decode($options['body'], true);
    $input = json_decode($body['input'], true);
    $check(count($input['sensorkatalog']) === 4 && $body['text']['format']['strict'], 'Katalog und striktes Schema');
    $reply = ['series' => $cases[$input['frage']][0], 'antwort' => 'Welcher Sensor?'];

    return new MockResponse(json_encode(['status' => 'completed', 'output' => [['content' => [
        ['type' => 'output_text', 'text' => json_encode($reply)],
    ]]]]));
});
$ctrl = new CohAktuellKi($api, $db, $ai, new RequestStack(), 'test', 'mock');
$ask = new ReflectionMethod($ctrl, 'askOpenAi');
$view = new class extends stdClass {
    public function render(): string
    {
        ob_start();
        include __DIR__.'/../contao/templates/frontend/ce_coh_aktuell_ki.html5';

        return ob_get_clean();
    }
};
$view->error = $view->summary = null;
$view->requestToken = $view->ticket = 'test';
$view->elementId = '1';
$view->executionEnabled = true;
$view->testMode = true;
$view->maxQuestionLength = 2000;
foreach ($cases as $question => [, $expected]) {
    $requests = $http->getRequestsCount();
    $proposal = $ask->invoke($ctrl, $question, $now);
    $check($requests === $http->getRequestsCount(), 'Keine Raspberry-Anfrage in der Vorschau');
    $view->question = $question.' <script>';
    $view->result = $proposal;
    $view->results = null;
    $html = $view->render();
    $check(!str_contains($html, '<script>') && str_contains($html, 'value="execute"') === (bool) $expected, 'Vorschau und Escaping');
    $results = Evaluation::run($proposal['plan'], $api);
    $check(array_map(static fn ($set) => array_column($set['rows'], 'q_wert'), $results) === $expected, $question);
    if ($expected) {
        $view->results = $results;
        $check(str_contains($view->render(), 'value="summary"'), 'Separate Auswertung');
        $view->summary = 'Zusammenfassung <script>';
        $html = $view->render();
        $check(!str_contains($html, '<script>') && !str_contains($html, 'value="summary"'), 'Auswertung');
        $view->summary = null;
    }
}
$build = static fn ($s) => Plan::build([$s], $catalog, $now);
$run = static fn ($s) => Evaluation::run($build($s), $api)[0]['rows'];
$check(array_column($run($meter), 'q_zeitraum') === ['17.12.2026', '18.12.2026', 'Summe'], 'Datumsbindung');
$check($run($meter)[2]['q_einheit'] === 'l', 'Einheit aus dem Messwert');
$backup = $data;
array_shift($data['new.meter']);
$check(array_column($run($meter), 'q_wert') === [null, 4.0, null], 'Fehlende Basis');
$data = $backup;
$data['new.meter'][1]['sensorEinheit'] = 'm³';
$reject(fn () => $run($meter), 'Einheitenwechsel');
$data = $backup;
$data['new.meter'] = [$data['new.meter'][0]];
$check(array_column($run($meter), 'q_wert') === [0.0, 0.0, 0.0], 'Unveränderter Zähler');
$data = $backup;
foreach ([['2026-03-29', '2026-03-30', 23], ['2026-10-25', '2026-10-26', 25],
    ['2024-02-01', '2024-03-01', 29, 'day'], ['2024-01-01', '2026-01-01', 24, 'month'],
    ['2024-01-01', '2026-01-01', 2, 'year'], ['2026-11-30', '2026-12-14', 2, 'week']] as $case) {
    [$start, $end, $count] = $case;
    $windows = $build($spec('new.meter', ['delta'], $case[3] ?? 'hour', false, $start, $end))[0]['windows'];
    $check(count($windows) === $count && count(array_unique(array_column($windows, 'label'))) === $count, 'Kalender '.$start);
}
$overlap = $meter;
$overlap['periods'][] = $meter['periods'][0];
foreach ([$spec('missing', ['last']), $spec('new.live', ['min']), $spec('new.temp', ['delta']),
    $spec('new.temp', ['avg'], 'day', true), $spec('new.temp', ['max'], 'hour', false, '2025-01-01'),
    $spec('new.temp', ['min'], 'day', false, '2026-02-30'), $overlap] as $invalid) {
    $reject(fn () => $build($invalid), 'Ungültiger Plan');
}
$reject(fn () => $run($spec('new.state', ['avg'])), 'Text als Zahl');
$check(array_column($run($spec('new.temp', ['first', 'last'])), 'q_wert') === [-2, 5], 'Anfang und Ende');
$check(array_column($run($spec('new.temp', ['min', 'avg', 'max'], 'none', false, '2026-12-01', '2026-12-02')), 'q_wert') === [null, null, null], 'Leere Historie');
$check(array_column($run($spec('new.meter', ['delta'], 'none')), 'q_wert') === [19.0], 'Mehrere Tage ohne Gruppierung');
$gap = $meter;
$gap['periods'] = [['start' => '2026-12-17', 'end' => '2026-12-17 01:00'], ['start' => '2026-12-18', 'end' => '2026-12-19']];
$check(array_column($run($gap), 'q_wert') === [10.0, 4.0, 14.0], 'Getrennte Zeiträume mit eigener Basis');
$data['new.temp'][0]['sensorID'] = 'another';
$reject(fn () => $run($temp), 'Fremder Sensor');
$data['new.temp'] = [];
for ($i = 0; $i < 20001; ++$i) $data['new.temp'][] = $point('new.temp', $day + $i, $i, '°C');
$check(array_column($run($spec('new.temp', ['count', 'max'])), 'q_wert') === [20001, 20000.0], 'Seitengrenze');
$data['new.state'] = [
    $point('new.state', $day, '{"cells":[{"value":0,"unit":"V"}]}', 'json'),
    $point('new.state', $day + 1, '{}', 'json'),
    $point('new.state', $day + 2, '{"cells":[{"value":4,"unit":"V"}],"secret":"private","status":"hidden"}', 'json'),
];
$discover = new ReflectionMethod($ctrl, 'catalog');
$fields = $discover->invoke($ctrl, true);
$paths = array_column($fields, null, 'sensorID')['new.state']['jsonPaths'];
$check(in_array('cells.0.value', $paths, true) && !in_array('secret', $paths, true)
    && !str_contains(json_encode($fields), 'hidden'), 'Nur erlaubte Feldnamen im Katalog');
$jsonSpec = $spec('new.state', ['min', 'max', 'avg', 'count']) + ['jsonPath' => 'cells.0.value'];
$plan = Plan::build([$jsonSpec], $fields, $now);
$check($plan === Plan::build([$jsonSpec], $discover->invoke($ctrl, false, $plan), $now), 'Freigegebener JSON-Pfad');
$rows = Evaluation::run($plan, $api)[0]['rows'];
$check(array_column($rows, 'q_wert') === [0.0, 4.0, 2.0, 2] && $rows[0]['q_einheit'] === 'V', 'JSON-History ohne fehlende Felder');
$reject(fn () => Plan::build([array_replace($jsonSpec, ['jsonPath' => 'cells.2.value'])], $fields, $now), 'Unbekannter Pfad');
$jsonSpec['operations'] = ['latest'];
$jsonSpec['periods'] = [];
$plan = Plan::build([$jsonSpec], $fields, $now);
$check(Evaluation::run($plan, $api)[0]['rows'][0]['q_wert'] === 4, 'Aktueller JSON-Wert');
$pair = Plan::build([$jsonSpec, array_replace($jsonSpec, ['jsonPath' => 'status'])], $fields, $now);
$requests = $http->getRequestsCount();
$result = Evaluation::run($pair, $api);
$check($result[1]['rows'][0]['q_wert'] === 'hidden' && $http->getRequestsCount() === $requests + 1, 'Zwei Felder aus demselben Snapshot');
$at = array_replace($jsonSpec, ['operations' => ['asof'], 'periods' => [['start' => '2026-12-17 00:00:02', 'end' => '']]]);
$check(Evaluation::run(Plan::build([$at], $fields, $now), $api)[0]['rows'][0]['q_wert'] === 4, 'JSON-Text aus Zeitpunktabfrage');
$data['new.state'][] = $point('new.state', $day + 3, '{}', 'json');
$check(Evaluation::run($plan, $api)[0]['rows'][0]['q_wert'] === null, 'Fehlender JSON-Wert bleibt unbekannt');
echo "OK: $checks Prüfungen, ".count($cases)." simulierte Fragen.\n";
