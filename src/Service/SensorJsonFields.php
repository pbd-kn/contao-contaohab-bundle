<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

final class SensorJsonFields
{
    public static function decode(mixed $value): ?array
    {
        if (is_string($value)) {
            $value = json_decode($value, true, 64);
        }

        return is_array($value) ? $value : null;
    }

    /** Only field names leave the server during discovery. */
    public static function paths(array $data): array
    {
        $paths = [];
        self::collect($data, '', $paths, 12);

        return $paths;
    }

    private static function collect(array $data, string $prefix, array &$paths, int $depth): void
    {
        foreach ($data as $key => $value) {
            if (count($paths) >= 512) break;
            $key = (string) $key;
            if (!preg_match('/^[\pL\pN_ :%-]{1,80}$/uD', $key)
                || preg_match('/passw|passwd|secret|token|credential|api.?key|private.?key|authorization|cookie|wlan.?key|psk/i', $key)) {
                continue;
            }
            $path = $prefix.$key;
            if (strlen($path) > 240) continue;
            if (is_array($value)) {
                if ($depth > 1) self::collect($value, $path.'.', $paths, $depth - 1);
            } elseif ($value === null || strlen((string) $value) <= 300) {
                $paths[] = $path;
            }
        }
    }

    public static function read(mixed $raw, string $path): array
    {
        $node = self::decode($raw);
        foreach (explode('.', $path) as $key) {
            if (!is_array($node) || !isset($node[$key])) return [null, ''];
            $parent = $node;
            $node = $node[$key];
        }
        if (!is_scalar($node)) return [null, ''];
        $unit = $parent[$key.'Unit'] ?? $parent[$key.'_unit'] ?? null;
        if ($key === 'value') $unit ??= $parent['unit'] ?? $parent['einheit'] ?? null;
        if (!is_string($unit) || !preg_match('/^[\pL\pN°%²³µ\/ ._-]{1,20}$/uD', $unit)) {
            $unit = match (strtolower($key)) {
                'soc', 'socsummary' => '%',
                default => preg_match('/_(kWh|Wh|kW|W|V|A|Hz|°C)$/D', $key, $match) ? $match[1] : '',
            };
        }

        return [is_bool($node) ? ($node ? 'true' : 'false') : $node, $unit];
    }
}
