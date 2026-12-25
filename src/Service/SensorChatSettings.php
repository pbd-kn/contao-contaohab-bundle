<?php

declare(strict_types=1);

namespace PbdKn\ContaoContaohabBundle\Service;

use Contao\ContentModel;

final class SensorChatSettings
{
    public const SERVICE_TIERS = ['auto', 'default', 'flex', 'fast', 'ultrafast', 'scale', 'priority'];

    /** DCA and frontend share the default, minimum and maximum of each setting. */
    public const LIMITS = [
        'coh_ki_timeout' => [120, 5, 300],
        'coh_ki_plan_tokens' => [8000, 256, 32000],
        'coh_ki_summary_tokens' => [2000, 128, 16000],
        'coh_ki_retries' => [2, 0, 5],
        'coh_ki_question_length' => [2000, 1, 10000],
        'coh_ki_turns' => [10, 1, 30],
        'coh_ki_context_length' => [1500, 1, 5000],
        'coh_ki_idle_minutes' => [30, 1, 1440],
        'coh_ki_approval_minutes' => [15, 1, 60],
    ];

    public static function read(?ContentModel $element, ?string $defaultModel): array
    {
        $model = trim((string) ($element->coh_ki_model ?? ''));
        $settings = ['model' => $model !== '' ? $model : trim((string) $defaultModel)];
        $tier = $element->coh_ki_service_tier ?? 'auto';
        $settings['service_tier'] = in_array($tier, self::SERVICE_TIERS, true) ? $tier : 'auto';
        $settings['coh_ki_test_mode'] = (bool) ($element->coh_ki_test_mode ?? false);
        foreach (self::LIMITS as $field => [$default, $min, $max]) {
            $value = filter_var($element->$field ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => $min, 'max_range' => $max],
            ]);
            $settings[$field] = $value === false ? $default : $value;
        }

        return $settings;
    }
}
