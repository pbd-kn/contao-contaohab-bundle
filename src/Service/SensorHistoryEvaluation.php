<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

use PbdKn\ContaoContaohabBundle\Exception\SensorAiResponseException;

final class SensorHistoryEvaluation
{
    /** SQL is only needed to find the last record at or before a boundary. */
    public static function lookup(string $id, int $at): string
    {
        $literal = str_replace("'", "''", $id);
        $sql = "SELECT s.sensorID, s.outputMode, v.tstamp, v.sensorValue, e.text AS q_einheit "
            ."FROM tl_coh_sensorvalue v JOIN tl_coh_sensors s ON s.id = v.sensor "
            ."LEFT JOIN tl_coh_sensoreinheiten e ON e.id = v.einheit "
            ."WHERE s.sensorID = '$literal' AND v.tstamp <= $at ORDER BY v.tstamp DESC LIMIT 2";
        try {
            SensorSqlProposal::validate([$sql]);
        } catch (\InvalidArgumentException) {
            throw new SensorAiResponseException('Die Sensor-ID ist für den Zeitabruf nicht zulässig.');
        }

        return $sql;
    }

    public static function run(array $plan, RaspberrySensorApiClient $api): array
    {
        $budget = 64;
        $latest = [];
        $results = [];
        foreach ($plan as $series) {
            $id = $series['id'];
            $ops = $series['operations'];
            $rows = [];
            $counter = $ops === ['delta'];
            $previous = null;
            $end = null;
            $points = null;
            foreach ($series['windows'] as $i => $window) {
                $from = $window['from'];
                $to = $window['to'];
                $single = $ops === ['asof'] || $ops === ['latest'];
                if ($single || $from !== $end) {
                    $previous = null;
                    if ($ops === ['latest']) {
                        if (!array_key_exists($id, $latest)) $latest[$id] = $api->fetchLatest([$id])[$id] ?? null;
                        $previous = $latest[$id];
                    } elseif ($single || $counter) {
                        $data = $api->executeSensorQueries([self::lookup($id, $from)])[0]['rows'] ?? null;
                        if (!is_array($data)) throw new SensorAiResponseException('Unvollständige Antwort für den Ausgangswert.');
                        $previous = $data[0] ?? null;
                        if ($previous !== null) {
                            if ((int) $previous['tstamp'] > $from || (isset($data[1]) && $data[1]['tstamp'] == $previous['tstamp'] && $data[1] !== $previous)) {
                                throw new SensorAiResponseException('Kein eindeutiger Ausgangswert zum gewählten Zeitpunkt.');
                            }
                            $previous['sensorEinheit'] = $previous['q_einheit'];
                        }
                    }
                    if (!$single) {
                        // Read adjacent buckets together. Counter boundaries close the preceding bucket.
                        $until = $to;
                        for ($j = $i + 1; isset($series['windows'][$j]) && $series['windows'][$j]['from'] === $until; ++$j) {
                            $until = $series['windows'][$j]['to'];
                        }
                        $points = $until > $from
                            ? $api->rawHistory($id, $from + (int) $counter, $until + (int) $counter, $budget)
                            : new \EmptyIterator();
                    }
                }
                $end = $to;
                $bucket = $single ? ($previous === null ? [] : [$previous])
                    : self::until($points, $to + (int) $counter, $previous);
                foreach (self::calculate($series, $window, $bucket, $counter ? $previous : null) as $row) {
                    $rows[] = $row;
                }
            }
            if ($series['total']) {
                $units = array_unique(array_column($rows, 'q_einheit'));
                $values = array_column($rows, 'q_wert');
                $known = count($units) === 1 && $units[0] !== '' && !in_array(null, $values, true);
                $rows[] = [
                    'q_zeitraum' => 'Summe', 'q_berechnung' => 'Zählerdifferenz',
                    'q_wert' => $known ? self::number(array_sum($values)) : null,
                    'q_einheit' => $known ? $units[0] : '', 'q_messzeit' => '',
                ];
            }
            $results[] = ['sensor' => $series['title'].' ('.$id.')', 'rows' => $rows];
        }

        return $results;
    }

    // Keep at most one page of readings in memory, even for an annual total.
    private static function until(\Iterator $points, int $end, ?array &$previous): \Generator
    {
        while ($points->valid() && (int) $points->current()['tstamp'] < $end) {
            $previous = $points->current();
            yield $previous;
            $points->next();
        }
    }

    private static function number(float $value): float
    {
        if (!is_finite($value)) throw new SensorAiResponseException('Messwert außerhalb des Zahlenbereichs.');

        return round($value, 10);
    }

    public static function calculate(array $series, array $window, iterable $points, ?array $baseline): array
    {
        $ops = $series['operations'];
        $counter = $ops === ['delta'];
        $numeric = (bool) array_intersect(['min', 'max', 'avg', 'delta'], $ops);
        $unit = null;
        $known = !$counter || $baseline !== null;
        $prev = $first = $last = $min = $max = null;
        $sum = 0.0;
        $count = 0;
        $firstTime = $lastTime = '';
        $read = static function (array $point) use ($series, $numeric, $counter, &$unit): mixed {
            if (!isset($point['sensorID'], $point['tstamp']) || !array_key_exists('sensorValue', $point)
                || !array_key_exists('outputMode', $point) || (string) $point['sensorID'] !== $series['id']
                || ($point['outputMode'] ?: 'absolute') !== $series['mode']) {
                throw new SensorAiResponseException('Sensorkonfiguration auf Raspberry und Contao stimmt nicht überein.');
            }
            $value = $point['sensorValue'];
            $current = trim((string) ($point['sensorEinheit'] ?? ''));
            if (($series['jsonPath'] ?? '') !== '') {
                [$value, $current] = SensorJsonFields::read($value, $series['jsonPath']);
                if ($value === null) return null;
            } elseif (strtolower((string) ($point['sensorValueType'] ?? '')) === 'json'
                || SensorJsonFields::decode($value) !== null) {
                throw new SensorAiResponseException('Bitte ein einzelnes JSON-Feld wählen.');
            }
            if ($current === '' || $current === '-') $current = $series['unit'];
            if ($current === '-') $current = '';
            if ($unit !== null && $unit !== $current) {
                throw new SensorAiResponseException('Einheit im Zeitraum gewechselt. Bitte getrennte Zeiträume wählen.');
            }
            $unit = $current;
            if (!is_scalar($value) || strtolower($unit) === 'json' || strlen((string) $value) > 300) {
                throw new SensorAiResponseException('Für strukturierte oder fehlende Werte wird ein einzelner Messwert benötigt.');
            }
            if ($numeric && (!is_numeric($value) || !is_finite((float) $value) || ($counter && (float) $value < 0))) {
                throw new SensorAiResponseException('Die ausgewählte Berechnung erfordert gültige numerische Messwerte.');
            }

            return $numeric ? (float) $value : $value;
        };
        if ($baseline !== null) $prev = $read($baseline);
        foreach ($points as $point) {
            $value = $read($point);
            if ($value === null) continue;
            $lastTime = date('d.m.Y H:i:s P', (int) $point['tstamp']);
            if (!$counter && isset($point['sample_count']) && ($series['jsonPath'] ?? '') === '') {
                if (!$count) {
                    $first = (float) $point['sample_first'];
                    $firstTime = date('d.m.Y H:i:s P', (int) $point['first_stamp']);
                }
                $last = $value;
                $count += (int) $point['sample_count'];
                $sum += (float) $point['sample_sum'];
                $min = min($min ?? INF, (float) $point['sample_min']);
                $max = max($max ?? -INF, (float) $point['sample_max']);
                continue;
            }
            if (++$count === 1) {
                $first = $value;
                $firstTime = $lastTime;
            }
            $last = $value;
            if ($counter) {
                if ($prev !== null) $sum += $value >= $prev ? $value - $prev : $value;
                $prev = $value;
            } elseif ($numeric) {
                $sum += $value;
                $min = $min === null ? $value : min($min, $value);
                $max = $max === null ? $value : max($max, $value);
            }
        }
        $rows = [];
        foreach ($ops as $op) {
            $rows[] = [
                'q_zeitraum' => $window['label'],
                'q_berechnung' => SensorHistoryPlan::OPERATIONS[$op],
                'q_wert' => match ($op) {
                    'delta' => $known ? self::number($sum) : null,
                    'min' => $min, 'max' => $max, 'avg' => $count ? self::number($sum / $count) : null,
                    'count' => $count, 'first' => $first, 'last', 'asof', 'latest' => $last,
                },
                'q_einheit' => $op === 'count' ? '' : ($unit ?? ''),
                'q_messzeit' => match ($op) {
                    'first' => $firstTime, 'last', 'asof', 'latest' => $lastTime,
                    'delta' => !$known ? 'Basis fehlt' : ($count ? $lastTime : 'Stand fortgeschrieben'),
                    default => '',
                },
            ];
        }

        return $rows;
    }
}
