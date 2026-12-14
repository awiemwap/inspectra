<?php

namespace App\Services\Saas;

/** Bounded dynamic translations, visible to LocalizationAudit. */
final class CommercialLabels
{
    private const LABELS = [
        'state' => [
            'active' => 'inspectra-ui.saas_sub_state_active',
            'trial' => 'inspectra-ui.saas_sub_state_trial',
            'suspended' => 'inspectra-ui.saas_sub_state_suspended',
            'archived' => 'inspectra-ui.saas_sub_state_archived',
            'inactive' => 'inspectra-ui.saas_sub_state_inactive',
            'administratively_blocked' => 'inspectra-ui.saas_sub_state_administratively_blocked',
            'unmapped' => 'inspectra-ui.saas_sub_state_unmapped',
            'invalid' => 'inspectra-ui.saas_sub_state_invalid',
            'pending' => 'inspectra-ui.saas_sub_state_pending',
            'grace_period' => 'inspectra-ui.saas_sub_state_grace_period',
            'read_only' => 'inspectra-ui.saas_sub_state_read_only',
        ],
        'interval' => [
            'monthly' => 'inspectra-ui.saas_sub_interval_monthly',
            'yearly' => 'inspectra-ui.saas_sub_interval_yearly',
            'trial' => 'inspectra-ui.saas_sub_interval_trial',
        ],
        'op' => [
            'read' => 'inspectra-ui.saas_sub_op_read',
            'write' => 'inspectra-ui.saas_sub_op_write',
            'export' => 'inspectra-ui.saas_sub_op_export',
            'manage_billing' => 'inspectra-ui.saas_sub_op_manage_billing',
        ],
        'kind' => [
            'feature_override' => 'inspectra-ui.saas_sub_kind_feature_override',
            'quota_override' => 'inspectra-ui.saas_sub_kind_quota_override',
            'feature_addon' => 'inspectra-ui.saas_sub_kind_feature_addon',
            'quota_addon' => 'inspectra-ui.saas_sub_kind_quota_addon',
        ],
        'mode' => [
            'allow' => 'inspectra-ui.saas_sub_mode_allow',
            'deny' => 'inspectra-ui.saas_sub_mode_deny',
            'enable' => 'inspectra-ui.saas_sub_mode_enable',
            'limited' => 'inspectra-ui.saas_sub_mode_limited',
            'unlimited' => 'inspectra-ui.saas_sub_mode_unlimited',
            'increase' => 'inspectra-ui.saas_sub_mode_increase',
        ],
        'billing' => [
            'pending' => 'inspectra-ui.billing_pending',
            'review' => 'inspectra-ui.billing_review',
            'paid' => 'inspectra-ui.billing_paid',
            'rejected' => 'inspectra-ui.billing_rejected',
            'cancelled' => 'inspectra-ui.billing_cancelled',
        ],
        'source' => [
            'legacy_assignment' => 'inspectra-ui.saas_sub_source',
            'self_registration' => 'inspectra-ui.billing_source_trial',
            'manual_payment' => 'inspectra-ui.billing_source_paid',
        ],
        'action' => [
            'paid_activation' => 'inspectra-ui.billing_source_paid',
            'assign' => 'inspectra-ui.saas_sub_action_assign',
            'extend' => 'inspectra-ui.saas_sub_action_extend',
            'switch' => 'inspectra-ui.saas_sub_action_switch',
            'suspend' => 'inspectra-ui.saas_sub_action_suspend',
            'resume' => 'inspectra-ui.saas_sub_action_resume',
            'archive' => 'inspectra-ui.saas_sub_action_archive',
            'create' => 'inspectra-ui.saas_sub_action_create',
            'revoke' => 'inspectra-ui.saas_sub_action_revoke',
        ],
    ];

    public static function get(string $group, string $key): string
    {
        return __(self::LABELS[$group][$key] ?? 'inspectra-ui.saas_sub_state_invalid');
    }
}
