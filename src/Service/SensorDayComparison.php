<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

final class SensorDayComparison
{
    public static function periods(string $question, \DateTimeImmutable $now): array
    {
        if (!preg_match('/\bgestern\b/iu', $question) || !preg_match('/\bvorgestern\b/iu', $question)
            || !preg_match('/\b(summe|insgesamt|gesamt|zusammen)\b/iu', $question)
            || !preg_match('/\b(getrennt|einzeln|jeweils|separat|pro tag)\b/iu', $question)
            || preg_match('/\bheute\b/iu', $question)) {
            return [];
        }

        $today = $now->setTime(0, 0);
        $periods = [];
        foreach ([-2, -1] as $offset) {
            $day = $today->modify($offset.' days');
            $periods[$day->format('Y-m-d')] = [
                'start' => $day->getTimestamp(),
                'ende' => $day->modify('+1 day')->getTimestamp(),
            ];
        }

        return $periods;
    }

    public static function error(array $periods, array $results): ?string
    {
        if (!$periods) return null;
        $dates = array_keys($periods);
        $expected = [...$dates, 'Summe'];
        if (!$results) return 'Keine Ergebnisse für den Tagesvergleich.';
        foreach ($results as $result) {
            $values = [];
            $units = [];
            foreach ($result['rows'] ?? [] as $row) {
                $label = $row['q_zeitraum'] ?? null;
                if (!in_array($label, $expected, true) || array_key_exists($label, $values)
                    || !array_key_exists('q_wert', $row) || !array_key_exists('q_einheit', $row)) {
                    return 'Je Messgröße genau eine Zeile pro ISO-Datum und eine Zeile Summe mit q_zeitraum, q_wert, q_einheit liefern.';
                }
                $value = $row['q_wert'];
                if ($value !== null && (!is_numeric($value) || !is_finite((float) $value))) {
                    return 'q_wert muss numerisch oder NULL sein.';
                }
                $values[$label] = $value === null ? null : (float) $value;
                $units[$label] = trim((string) $row['q_einheit']);
            }
            if (count($values) !== 3) {
                return 'Fehlende Zeilen für '.implode(', ', array_diff($expected, array_keys($values))).'. Keine Zeiträume ausfiltern.';
            }
            $a = $values[$dates[0]];
            $b = $values[$dates[1]];
            $sum = $values['Summe'];
            if ($a === null || $b === null || $units[$dates[0]] === '' || $units[$dates[0]] !== $units[$dates[1]]) {
                if ($sum !== null) return 'Bei fehlenden Werten oder uneinheitlichen bzw. unbekannten Einheiten Summe als NULL ausgeben.';
            } elseif ($sum === null || $units['Summe'] !== $units[$dates[0]] || !is_finite($a + $b)
                || abs($a + $b - $sum) > max(1e-10, abs($sum) * PHP_FLOAT_EPSILON * 4)) {
                return 'Summe und Einheit müssen den beiden Tageswerten entsprechen.';
            }
        }

        return null;
    }
}
