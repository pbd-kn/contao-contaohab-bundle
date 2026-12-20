<?php

declare(strict_types=1);

// Isolated controller fixture. Never initialize Contao, OpenAI or the Raspberry.
namespace Contao\CoreBundle\Controller\ContentElement {
    abstract class AbstractContentElementController {}
}

namespace Contao {
    final class ContentModel { public int $id = 1; }
    final class System
    {
        public static function getContainer(): self { return new self(); }
        public function get(string $name): self { return $this; }
        public function getParameter(string $name): string { return 'csrf'; }
        public function getDefaultTokenValue(): string { return 'fixture'; }
        public function isTokenValid($token): bool { return $token->getValue() === 'fixture'; }
    }
}

namespace {
    use Contao\ContentModel;
    use Doctrine\DBAL\DriverManager;
    use PbdKn\ContaoContaohabBundle\Controller\ContentElement\CohAktuellKi;
    use PbdKn\ContaoContaohabBundle\Service\RaspberrySensorApiClient;
    use PbdKn\ContaoContaohabBundle\Service\SensorConversation;
    use Symfony\Component\HttpClient\MockHttpClient;
    use Symfony\Component\HttpClient\Response\MockResponse;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\RequestStack;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\HttpFoundation\Session\Session;
    use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

    require $argv[1] ?? __DIR__.'/../vendor/autoload.php';
    date_default_timezone_set('Europe/Berlin');
    $checks = 0;
    $check = static function (bool $ok, string $reason) use (&$checks): void {
        if (!$ok) throw new RuntimeException($reason);
        ++$checks;
    };
    $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
    $db->executeStatement('CREATE TABLE tl_coh_sensors (sensorID TEXT, sensorTitle TEXT, sensorEinheit TEXT, sensorValueType TEXT, outputMode TEXT, isHistory TEXT, sensorComment TEXT, sensorActive TEXT)');
    $db->executeStatement("INSERT INTO tl_coh_sensors VALUES ('meter1','Entnahme A','','float','counter','1','','1'),('meter2','Bezug B','','float','counter','1','','1')");
    $inputs = [];
    $http = new MockHttpClient(static function ($method, $url, $options) use (&$inputs) {
        $body = json_decode($options['body'], true);
        $input = json_decode($body['input'], true);
        $inputs[] = $input;
        $output = 'Ergebnis <script>';
        if (isset($input['sensorkatalog'])) {
            $series = [];
            foreach ($input['frage'] === 'Beides' ? ['meter1', 'meter2'] : ['meter1'] as $id) {
                $series[] = ['sensorID' => $id, 'operations' => ['delta'], 'periods' => [
                    ['start' => '2025-01-01', 'end' => '2025-01-02'],
                ], 'group' => 'none', 'total' => false];
            }
            $output = json_encode(['series' => $series, 'antwort' => '']);
        }

        return new MockResponse(json_encode(['status' => 'completed', 'output' => [['content' => [
            ['type' => 'output_text', 'text' => $output],
        ]]]]));
    });
    $pi = new MockHttpClient(static function ($method, $url, $options) {
        if ($method === 'POST') {
            $id = str_contains($options['body'], 'meter2') ? 'meter2' : 'meter1';
            $base = ['sensorID' => $id, 'tstamp' => 1, 'outputMode' => 'counter', 'sensorValue' => 100, 'q_einheit' => 'l'];
            return new MockResponse(json_encode(['ok' => true, 'results' => [['rows' => [$base]]]]));
        }
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        return new MockResponse(json_encode(['ok' => true, 'rows' => [[
            'sensorID' => $q['sensorIDs'], 'tstamp' => $q['from'], 'sensorValue' => 123,
            'sensorEinheit' => 'l', 'outputMode' => 'counter',
        ]]]));
    });
    $api = new RaspberrySensorApiClient($pi, ['raspberryApiBaseUrl' => 'https://test.invalid', 'raspberryApiToken' => 'test']);
    $controller = new CohAktuellKi($api, $db, $http, new RequestStack(), 'test', 'mock');
    $session = new Session(new MockArraySessionStorage());
    $run = static function ($action, $question = '', $ticket = '', $csrf = 'fixture', $id = 1) use ($controller, $session) {
        $request = Request::create('http://localhost/ki-test?x=1&y=2', $action === 'get' ? 'GET' : 'POST', [
            'coh_action' => $action, 'coh_ki_question' => $question, 'coh_ticket' => $ticket,
            'REQUEST_TOKEN' => $csrf, 'coh_ki_element' => (string) $id,
        ]);
        $request->setSession($session);
        $view = new class extends stdClass {
            public function getResponse(): Response
            {
                ob_start();
                include __DIR__.'/../contao/templates/frontend/ce_coh_aktuell_ki.html5';
                return new Response(ob_get_clean());
            }
        };
        $model = new ContentModel();
        $model->id = $id;
        $response = (new ReflectionMethod($controller, 'getResponse'))->invoke($controller, $view, $model, $request);
        $view->html = $response->getContent();

        return $view;
    };
    $a = $run('ask', 'Was habe ich gestern verbraucht?');
    $check(!$a->ticket && str_contains($a->html, 'Entnahme A') && !$inputs, 'Lokale Klärung');
    $b = $run('ask', 'Beides');
    $check(count($b->result['plan']) === 2 && count($inputs[0]['verlauf'][0]['auswahl']) === 2, 'Rückfrage und Auswahl');
    $check($pi->getRequestsCount() === 0, 'Vorschau liest keine Messwerte');
    $c = $run('execute', 'Beides', $b->ticket);
    foreach ([$a, $b, $c] as $page) {
        $check(substr_count($page->html, '<form ') === substr_count($page->html, 'action="/ki-test?x=1&amp;y=2#coh-ki-current-1"'), 'Alle Formulare bleiben auf der aktuellen Seite');
    }
    $check(count($c->results) === 2 && count($c->history) === 1, 'Kein doppelter Beitrag');
    $d = $run('ask', 'Und vorgestern?');
    $check(!str_contains(json_encode($inputs[1]['verlauf']), 'q_wert') && !str_contains(json_encode($inputs[1]), $b->ticket), 'Kein Versand unbestätigter Tabellen oder Tickets');
    $check($run('execute', 'Beides', $b->ticket)->error !== null && $pi->getRequestsCount() === 4, 'Alte Freigabe gesperrt');
    $run('execute', $d->question, $d->ticket);
    $run('summary', $d->question, $d->ticket);
    $e = $run('ask', 'Wie viel zusammen?');
    $check(count($e->history) === 3 && str_contains($e->html, 'Ergebnis &lt;script&gt;'), 'Chronologie und Escaping');
    $check(end($inputs)['verlauf'][2]['antwort'] === 'Ergebnis <script>', 'Antwort als Kontext');
    $check($run('get')->question === $e->question && $run('get', '', '', 'fixture', 2)->question === '', 'Neuladen und Elementtrennung');
    $check($run('reset', '', '', 'invalid')->question === $e->question, 'CSRF bei Reset');
    $check($run('reset')->result === null && $run('execute', $e->question, $e->ticket)->error !== null, 'Reset entwertet Freigabe');
    $run('ask', 'Zähler');
    $check(end($inputs)['verlauf'] === [], 'Leerer Kontext nach Reset');
    $chat = new SensorConversation($session, 'coh_ki_1', 'guest');
    $turn = $chat->current();
    for ($i = 1; $i <= 12; ++$i) {
        $turn['question'] = 'Frage '.$i;
        $chat->append($turn);
    }
    $check(count($chat->context()) === 10 && $chat->history()[0]['question'] === 'Frage 3', 'Rollierendes Fenster');
    $check((new SensorConversation(new Session(new MockArraySessionStorage()), 'coh_ki_1', 'guest'))->current() === null, 'Getrennte Sitzungen');
    $check((new SensorConversation($session, 'coh_ki_1', 'member'))->current() === null, 'Benutzerwechsel');
    $run('ask', 'Neuer Verlauf');
    $saved = $session->get('coh_ki_1');
    $check(abs($saved['until'] - time() - 1800) < 3, '30 Minuten');
    $saved['until'] = time() - 1;
    $session->set('coh_ki_1', $saved);
    $check($run('get')->result === null && !$session->has('coh_ki_1'), 'Ablauf');
    echo "OK: $checks Dialogprüfungen.\n";
}
