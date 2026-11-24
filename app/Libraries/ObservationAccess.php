<?php

namespace App\Libraries;

/**
 * Who may see or change one observation. Extracted from the observations
 * controller so source-document access uses exactly the same rules.
 */
final class ObservationAccess
{
    public static function canView(array $row, array $user): bool
    {
        $role = $user['role'] ?? '';
        $classification = $row['classification'] ?? 'internal';

        if (in_array($role, ['executive_read_only', 'public_viewer'], true) && $row['workflow_status'] !== 'published') {
            return false;
        }
        if ($role === 'public_viewer' && $classification !== 'public') {
            return false;
        }
        if ($classification === 'restricted') {
            return in_array($role, ['system_administrator', 'data_protection_officer'], true);
        }
        if ($classification === 'confidential' && ! in_array($role, ['system_administrator', 'data_protection_officer', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            return (int) $row['office_id'] === (int) ($user['office_id'] ?? 0);
        }

        return in_array($role, ['system_administrator', 'data_protection_officer', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'executive_read_only', 'public_viewer'], true)
            || (int) $row['office_id'] === (int) ($user['office_id'] ?? 0);
    }

    public static function canEdit(array $row, array $user): bool
    {
        if (! self::canView($row, $user)) {
            return false;
        }
        if (($user['role'] ?? '') === 'system_administrator') {
            return true;
        }

        return in_array($user['role'] ?? '', ['ppdo_administrator', 'office_submitter', 'office_data_steward'], true)
            && (int) $row['office_id'] === (int) ($user['office_id'] ?? 0);
    }
}
