<?php
namespace App\Services;

/** Pure detection from validated snapshot answers; no persistent finding writes. */
final class InspectionFindingDetection
{
    public function detect(array $snapshot, array $values): array
    {
        $findings = [];
        foreach ($snapshot['questions'] as $q) {
            $type = $q['type'];
            if (!in_array($type, ['pass_fail_na','boolean','number','date'], true)) continue;
            $config = $q['config'] ?? [];
            $result = InspectionQuestionRules::answer($type, $config, $values[$q['id']] ?? null, false);
            if (!$result['finding']) continue;
            $value = $result['value'];
            $reason = match ($type) {
                'pass_fail_na' => 'failed_check',
                'boolean' => 'unexpected_boolean',
                'number' => isset($config['min']) && (float)$value < (float)$config['min'] ? 'below_minimum' : 'above_maximum',
                'date' => isset($config['min_date']) && $value < $config['min_date'] ? 'before_minimum_date' : 'after_maximum_date',
            };
            $findings[] = [
                'question_id' => $q['id'], 'label' => $q['label'], 'position' => $q['position'],
                'reason' => $reason, 'actual' => $value,
                'reference' => array_intersect_key($config, array_flip(['expected','min','max','unit','min_date','max_date'])),
                'severity' => 'unclassified',
                'recommended_action' => 'Review the nonconformity and determine corrective action.',
            ];
        }
        return $findings;
    }
}
