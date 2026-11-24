<?php

namespace App\Libraries;

/**
 * Visibility and edit rules for projects. Restricted projects stay with the
 * administrator and data protection officer.
 */
final class ProjectAccess
{
    private const PRIVILEGED = ['system_administrator', 'data_protection_officer', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'executive_read_only'];

    public static function canView(array $project, array $user): bool
    {
        $role = $user['role'] ?? '';
        $classification = $project['classification'] ?? 'internal';

        if ($classification === 'restricted') {
            return in_array($role, ['system_administrator', 'data_protection_officer'], true);
        }
        if ($classification === 'confidential' && ! in_array($role, self::PRIVILEGED, true)) {
            return (int) ($project['office_id'] ?? 0) === (int) ($user['office_id'] ?? 0);
        }

        return in_array($role, self::PRIVILEGED, true)
            || (int) ($project['office_id'] ?? 0) === (int) ($user['office_id'] ?? 0);
    }

    public static function canEdit(array $project, array $user): bool
    {
        if (! self::canView($project, $user)) {
            return false;
        }
        if (in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true)) {
            return true;
        }

        return in_array($user['role'] ?? '', ['office_submitter', 'office_data_steward'], true)
            && (int) ($project['office_id'] ?? 0) === (int) ($user['office_id'] ?? 0);
    }

    public static function canAttach(array $project, array $user): bool
    {
        return self::canView($project, $user) && in_array($user['role'] ?? '', [
            'system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver',
            'office_submitter', 'office_data_steward',
        ], true);
    }
}
