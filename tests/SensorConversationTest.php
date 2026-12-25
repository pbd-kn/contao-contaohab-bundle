<?php

declare(strict_types=1);

// Isolated controller fixture. Never initialize Contao, OpenAI or the Raspberry.
namespace Contao\CoreBundle\Controller\ContentElement {
    abstract class AbstractContentElementController {}
}

namespace Contao {
    final class ContentModel extends \stdClass { public int $id = 1; }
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
    use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
    use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
    use Symfony\Component\Security\Core\User\InMemoryUser;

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
    $requests = [];
    $http = new MockHttpClient(static function ($method, $url, $options) use (&$inputs, &$requests) {
        $body = json_decode($options['body'], true);
        $requests[] = [$body['model'], $body['max_output_tokens'], (int) $options['max_duration'], $body['service_tier']];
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
        if (isset($q['latest'])) {
            return new MockResponse(json_encode(['ok' => true, 'rows' => [[
                'sensorID' => 'json1', 'tstamp' => time(), 'sensorValue' => '{"battery":{"soc":75}}',
                'sensorEinheit' => 'json', 'outputMode' => '',
            ]]]));
        }
        return new MockResponse(json_encode(['ok' => true, 'rows' => [[
            'sensorID' => $q['sensorIDs'], 'tstamp' => $q['from'], 'sensorValue' => 123,
            'sensorEinheit' => 'l', 'outputMode' => 'counter',
        ]]]));
    });
    $api = new RaspberrySensorApiClient($pi, ['raspberryApiBaseUrl' => 'https://test.invalid', 'raspberryApiToken' => 'test']);
    class_alias(InMemoryUser::class, Contao\FrontendUser::class);
    $tokens = new TokenStorage();
    $member = new InMemoryUser('test-member', null, ['ROLE_MEMBER']);
    $login = new UsernamePasswordToken($member, 'contao_frontend', $member->getRoles());
    $controller = new CohAktuellKi($api, $db, $http, new RequestStack(), 'test', 'mock', $tokens, true);
    $session = new Session(new MockArraySessionStorage());
    $run = static function ($action, $question = '', $ticket = '', $csrf = 'fixture', $id = 1) use (&$controller, $session) {
        $request = Request::create('https://host.example/ki-test?x=1&y=2', $action === 'get' ? 'GET' : 'POST', [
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
        if ($id !== 4) $model->coh_ki_test_mode = '1';
        if ($id === 3) {
            $model->coh_ki_model = 'model-three';
            $model->coh_ki_service_tier = 'flex';
            $model->coh_ki_timeout = '42';
            $model->coh_ki_plan_tokens = '1234';
            $model->coh_ki_summary_tokens = '456';
            $model->coh_ki_retries = '0';
            $model->coh_ki_question_length = '40';
            $model->coh_ki_turns = '2';
            $model->coh_ki_context_length = '4';
            $model->coh_ki_idle_minutes = '7';
            $model->coh_ki_approval_minutes = '3';
        }
        $response = (new ReflectionMethod($controller, 'getResponse'))->invoke($controller, $view, $model, $request);
        $view->html = $response->getContent();

        return $view;
    };
    $check($run('get')->html === '' && $run('ask', 'Zähler')->html === '' && !$inputs, 'Gast gesperrt');
    $tokens->setToken(new UsernamePasswordToken($member, 'backend', ['ROLE_ADMIN']));
    $check($run('ask', 'Zähler')->html === '' && !$inputs, 'Keine Mitgliedsrolle');
    $tokens->setToken($login);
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
    $owner = get_class($member).'|'.$member->getUserIdentifier();
    $chat = new SensorConversation($session, 'coh_ki_1', $owner);
    $turn = $chat->current();
    for ($i = 1; $i <= 12; ++$i) {
        $turn['question'] = 'Frage '.$i;
        $chat->append($turn);
    }
    $check(count($chat->context()) === 10 && $chat->history()[0]['question'] === 'Frage 3', 'Rollierendes Fenster');
    $check((new SensorConversation(new Session(new MockArraySessionStorage()), 'coh_ki_1', $owner))->current() === null, 'Getrennte Sitzungen');
    $check((new SensorConversation($session, 'coh_ki_1', 'member'))->current() === null, 'Benutzerwechsel');
    $run('ask', 'Neuer Verlauf');
    $saved = $session->get('coh_ki_1');
    $check(abs($saved['until'] - time() - 1800) < 3, '30 Minuten');
    $saved['until'] = time() - 1;
    $session->set('coh_ki_1', $saved);
    $check($run('get')->result === null && !$session->has('coh_ki_1'), 'Ablauf');
    $check($run('ask', str_repeat('A', 41), id: 3)->error !== null, 'Individuelle Fragelänge');
    $custom = $run('ask', 'Zähler', id: 3);
    $check(str_contains($custom->html, 'maxlength="40"') && $custom->chatTurns === 2 && $custom->idleMinutes === 7, 'Frontend-Einstellungen');
    $check(end($requests) === ['model-three', 1234, 42, 'flex'], 'Modell, Plan, Zeitlimit und Tarif');
    $saved = $session->get('coh_ki_3');
    $check(abs($saved['until'] - time() - 420) < 3 && abs($saved['turns'][0]['expires'] - time() - 180) < 3, 'Individuelle Fristen');
    $run('execute', 'Zähler', $custom->ticket, id: 3);
    $run('summary', 'Zähler', $custom->ticket, id: 3);
    $check(end($requests) === ['model-three', 456, 42, 'flex'], 'Auswertungslimit und Tarif');
    $run('ask', 'Und gestern?', id: 3);
    $check(end($inputs)['verlauf'][0]['antwort'] === 'Erge', 'Kontext gekürzt');
    $check(count($run('ask', 'Und heute?', id: 3)->history) === 1, 'Verlaufsgrenze');
    $run('ask', 'Zähler');
    $check(end($requests) === ['mock', 8000, 120, 'auto'], 'Keine Übernahme zwischen Inhaltselementen');
    $ticket = $run('get')->ticket;
    $before = $pi->getRequestsCount();
    $tokens->setToken(null);
    $check($ticket && $run('execute', 'Zähler', $ticket)->html === '', 'Ausloggen sperrt gültiges Ticket');
    $tokens->setToken($login);
    $db->executeStatement("INSERT INTO tl_coh_sensors VALUES ('json1','Batterie','json','json','','1','','1')");
    $before = $pi->getRequestsCount();
    $normal = $run('ask', 'Zähler', id: 4);
    $check($normal->summary === 'Ergebnis <script>' && $normal->results !== null && !$normal->ticket, 'Direkte Abfrage und KI-Auswertung');
    $check($pi->getRequestsCount() === $before + 3 && in_array('battery.soc', array_column($inputs[count($inputs) - 2]['sensorkatalog'], 'jsonPaths')[0], true), 'Automatische JSON-Feldsuche');
    $check(!str_contains($normal->html, 'coh_json') && !str_contains($normal->html, 'Geplante Abfrage') && !str_contains($normal->html, 'value="execute"') && !str_contains($normal->html, 'Auswertung der Raspberry-Messwerte'), 'Normalmodus zeigt nur KI-Antwort');
    $before = $pi->getRequestsCount();
    $check($run('get', id: 4)->summary === $normal->summary && $pi->getRequestsCount() === $before, 'Neuladen ohne erneute Abfrage');
    $controller = new CohAktuellKi($api, $db, $http, new RequestStack(), 'test', 'mock', $tokens);
    $check($run('execute', 'Zähler', $ticket)->error !== null && $pi->getRequestsCount() === $before, 'Schalter sperrt bestehendes Ticket');
    $preview = $run('ask', 'Zähler');
    $check($preview->result['plan'] && !$preview->ticket && !str_contains($preview->html, 'coh_json'), 'Standardmäßig nur Vorschau');
    echo "OK: $checks Dialogprüfungen.\n";
}
