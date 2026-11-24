<?php

namespace App\Libraries;

/**
 * Who may see or attach evidence to one data-table submission. Mirrors the
 * rules the fill and review screens already apply.
 */
final class DataFormAccess
{
    public static function canViewSubmission(array $submission, array $user): bool
    {
        $role = $user['role'] ?? '';

        if (($submission['classification'] ?? 'internal') === 'restricted') {
            return in_array($role, ['system_administrator', 'data_protection_officer'], true);
        }
        if (in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'data_protection_officer'], true)) {
            return true;
        }

        return in_array($role, ['office_submitter', 'office_data_steward'], true)
            && (int) ($submission['office_id'] ?? 0) === (int) ($user['office_id'] ?? 0);
    }

    public static function canAttach(array $submission, array $user): bool
    {
        if (! self::canViewSubmission($submission, $user)) {
            return false;
        }

        return in_array($user['role'] ?? '', [
            'system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver',
            'office_submitter', 'office_data_steward',
        ], true);
    }
}
