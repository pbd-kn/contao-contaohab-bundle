<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

use DateTimeImmutable;
use InvalidArgumentException;

final class SensorHistoryPlan
{
    public const OPERATIONS = [
        'delta' => 'Zählerdifferenz', 'min' => 'Minimum', 'max' => 'Maximum',
        'avg' => 'Messwertmittel', 'first' => 'Erster Wert', 'last' => 'Letzter Wert',
        'count' => 'Messwertanzahl', 'asof' => 'Stand zum Zeitpunkt', 'latest' => 'Aktueller Wert',
    ];

    /** Offer actual counter titles for an unspecific initial consumption question. */
    public static function consumptionChoices(string $question, array $catalog, array $context): array
    {
        if (!preg_match('/\bverbrauch(?:t|e|en|s)?\b/iu', $question)
            || preg_match('/wasser|strom|netz|gas|energie|heiz|öl|akku|batterie|kwh|liter|wärme/iu', $question)) {
            return [];
        }
        $choices = [];
        foreach ($catalog as $sensor) {
            $title = trim((string) $sensor['sensorTitle']);
            if ($sensor['outputMode'] !== 'counter' || (string) $sensor['isHistory'] !== '1'
                || !preg_match('/verbrauch|entnahme|bezug/iu', $title)
                || preg_match('/einspeis|erzeug/iu', $title)) {
                continue;
            }
            if (stripos($question, (string) $sensor['sensorID']) !== false || mb_stripos($question, $title) !== false) {
                return [];
            }
            $choices[$sensor['sensorID']] = $title;
        }
        $last = $context[array_key_last($context)] ?? [];
        if (array_intersect(array_column($last['messplan'] ?? [], 'sensorID'), array_keys($choices))) {
            return [];
        }

        return count($choices) >= 2 && count($choices) <= 10 ? $choices : [];
    }

    public static function schema(): array
    {
        $object = static fn (array $fields): array => [
            'type' => 'object', 'properties' => $fields, 'required' => array_keys($fields), 'additionalProperties' => false,
        ];
        $string = ['type' => 'string'];
        $period = $object(['start' => $string, 'end' => $string]);
        $series = $object([
            'sensorID' => $string,
            'jsonPath' => $string,
            'operations' => ['type' => 'array', 'items' => $string + ['enum' => array_keys(self::OPERATIONS)]],
            'periods' => ['type' => 'array', 'items' => $period],
            'group' => $string + ['enum' => ['none', 'hour', 'day', 'week', 'month', 'year']],
            'total' => ['type' => 'boolean'],
        ]);

        return $object(['series' => ['type' => 'array', 'items' => $series], 'antwort' => $string]);
    }

    private static function date(string $value, DateTimeImmutable $now): DateTimeImmutable
    {
        foreach (['Y-m-d', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i:sP'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value, $now->getTimezone());
            if ($date && $date->format($format) === $value && $date->getTimestamp() >= 0) {
                return $date->setTimezone($now->getTimezone());
            }
        }
        throw new InvalidArgumentException('Ungültiger lokaler Zeitpunkt. Bitte Datum und Uhrzeit prüfen.');
    }

    /** Freeze local calendar boundaries before confirmation. */
    public static function build(array $input, array $catalog, DateTimeImmutable $now): array
    {
        $sensors = array_column($catalog, null, 'sensorID');
        $plan = [];
        $size = 0;
        $ranges = 0;
        if (count($input) > 10) throw new InvalidArgumentException('Maximal zehn Messreihen pro Frage.');
        foreach ($input as $spec) {
            $id = $spec['sensorID'];
            $sensor = $sensors[$id] ?? null;
            $ops = array_unique($spec['operations']);
            if (!$sensor || $id === '' || trim($id) !== $id || str_contains($id, ',') || !$ops || array_diff($ops, array_keys(self::OPERATIONS))) {
                throw new InvalidArgumentException('Sensor oder Berechnung fehlt im aktiven Katalog.');
            }
            $path = $spec['jsonPath'] ?? '';
            $json = isset($sensor['jsonPaths']) || strtolower((string) $sensor['sensorValueType']) === 'json'
                || strtolower((string) $sensor['sensorEinheit']) === 'json';
            if (($json || $path !== '') && (!in_array($path, $sensor['jsonPaths'] ?? [], true) || in_array('delta', $ops, true))) {
                throw new InvalidArgumentException('Für JSON nur einen angebotenen Feldpfad ohne Zählerdifferenz verwenden.');
            }
            if ($json) {
                $sensor['sensorTitle'] .= ' · '.$path;
                $sensor['sensorEinheit'] = '';
            }
            $mode = $sensor['outputMode'] ?: 'absolute';
            $point = in_array('asof', $ops, true);
            $latest = in_array('latest', $ops, true);
            $counter = in_array('delta', $ops, true);
            if (!$latest && (string) $sensor['isHistory'] !== '1') {
                throw new InvalidArgumentException('Für diesen Sensor ist keine Historie aktiviert.');
            }
            if ($counter && $mode !== 'counter') {
                throw new InvalidArgumentException('Differenzen sind nur für echte Zähler zulässig.');
            }
            if (($point || $latest || $counter) && count($ops) !== 1) {
                throw new InvalidArgumentException('Zeitpunkt, aktueller Wert und Zählerdifferenz benötigen je eine eigene Messreihe.');
            }
            if ($spec['total'] && !$counter) {
                throw new InvalidArgumentException('Nur Zählerdifferenzen dürfen über Zeiträume addiert werden.');
            }
            if (($latest || $point) && $spec['group'] !== 'none') {
                throw new InvalidArgumentException('Einzelstände ohne Gruppierung abfragen.');
            }
            if ($latest && $spec['periods'] !== []) throw new InvalidArgumentException('Aktuelle Werte ohne Zeitraum abfragen.');
            $periods = $latest ? [['start' => $now->format('c')]] : $spec['periods'];
            if (!$periods || ($ranges += count($periods)) > 32) {
                throw new InvalidArgumentException('Ein bis 32 Zeitbereiche sind möglich. Für Zeitreihen Gruppierung nutzen.');
            }
            $windows = [];
            foreach ($periods as $period) {
                if ($point && $period['end'] !== '') throw new InvalidArgumentException('Nur einen Zeitpunkt für asof angeben.');
                $start = self::date($period['start'], $now);
                if ($start > $now) throw new InvalidArgumentException('Der Beginn liegt in der Zukunft.');
                $end = $latest || $point ? $start : self::date($period['end'], $now);
                if (!$latest && !$point && $end <= $start) throw new InvalidArgumentException('Das Ende muss nach dem Beginn liegen.');
                $partial = $end > $now;
                $end = min($end, $now);
                do {
                    $next = match ($spec['group']) {
                        'none' => $end,
                        'hour' => $start->setTimestamp($start->getTimestamp() + 3600),
                        'day' => $start->modify('tomorrow midnight'),
                        'week' => $start->modify('next monday midnight'),
                        'month' => $start->modify('first day of next month midnight'),
                        'year' => $start->setDate((int) $start->format('Y') + 1, 1, 1)->setTime(0, 0),
                        default => throw new InvalidArgumentException('Unbekannte Gruppierung.'),
                    };
                    $next = min($next, $end);
                    if (($size += count($ops)) > 500) throw new InvalidArgumentException('Maximal 500 Ergebniszeilen. Größere Intervalle wählen.');
                    $label = $latest ? 'Aktuell bei Ausführung' : $start->format('d.m.Y H:i:s P');
                    if ($next > $start) {
                        $label = $start->format('H:i:s') === '00:00:00' && $next == $start->modify('+1 day')
                            ? $start->format('d.m.Y')
                            : $label.' – '.$next->format('d.m.Y H:i:s P');
                    }
                    $windows[] = [
                        'from' => $start->getTimestamp(), 'to' => $next->getTimestamp(),
                        'label' => $label.($partial && $next == $end ? ' (laufend)' : ''),
                    ];
                    $start = $next;
                } while ($start < $end);
            }
            usort($windows, static fn ($a, $b) => $a['from'] <=> $b['from']);
            foreach ($windows as $i => $window) {
                if ($i && ($windows[$i-1]['to'] > $window['from'] || $windows[$i-1]['from'] === $window['from'])) {
                    throw new InvalidArgumentException('Doppelte oder überlappende Zeiträume in einer Messreihe.');
                }
            }
            $total = $spec['total'] && count($windows) > 1;
            if ($total && ++$size > 500) throw new InvalidArgumentException('Maximal 500 Ergebniszeilen einschließlich Summen.');
            foreach ($plan as $existing) {
                if ($existing['id'] === $id && $existing['jsonPath'] === $path && array_intersect($ops, $existing['operations'])) {
                    throw new InvalidArgumentException('Alle Zeiträume derselben Berechnung in einer Messreihe zusammenfassen.');
                }
            }
            $plan[] = [
                'id' => $id, 'title' => $sensor['sensorTitle'], 'mode' => $mode, 'type' => $sensor['sensorValueType'],
                'unit' => trim((string) $sensor['sensorEinheit']), 'operations' => array_values($ops),
                'windows' => $windows, 'total' => $total, 'jsonPath' => $path,
            ];
        }

        return $plan;
    }

    public static function describe(array $plan): string
    {
        $lines = [];
        foreach ($plan as $series) {
            $ops = array_map(static fn ($op) => self::OPERATIONS[$op], $series['operations']);
            $dates = array_column($series['windows'], 'label');
            $period = count($dates) <= 3 ? implode(', ', $dates) : count($dates).' Intervalle von '.$dates[0].' bis '.end($dates);
            $lines[] = $series['title'].' ('.$series['id'].') · '.implode(', ', $ops).($series['total'] ? ' und Summe' : '')."\n".$period;
        }

        return implode("\n\n", $lines);
    }
}
