<?php

namespace App\Libraries;

/**
 * Small, deterministic reminders for the dashboard. No mail is sent: these
 * are the things an account should act on when it signs in.
 */
final class Reminders
{
    /**
     * @return list<array{level: string, title: string, detail: string, url: string}>
     */
    public function forUser(array $user): array
    {
        $db = db_connect();
        $role = (string) ($user['role'] ?? '');
        $reminders = [];

        $periods = $db->table('reporting_periods')
            ->where('is_open', 1)
            ->orderBy('ends_on', 'ASC')
            ->get()->getResultArray();

        // A period that ran past its end date but was never closed.
        $ended = array_filter($periods, static fn ($p) => ! empty($p['ends_on']) && $p['ends_on'] < date('Y-m-d'));
        if ($ended !== []) {
            $reminders[] = [
                'level' => 'danger',
                'title' => count($ended) . ' open period(s) have passed their end date',
                'detail' => 'Close them when the figures are final: ' . implode(', ', array_column($ended, 'label')) . '.',
                'url' => site_url('admin/catalog'),
            ];
        }

        // Open periods closing within a month.
        foreach ($periods as $period) {
            if (empty($period['ends_on']) || $period['ends_on'] < date('Y-m-d')) {
                continue;
            }
            $days = (int) floor((strtotime($period['ends_on']) - strtotime(date('Y-m-d'))) / 86400);
            if ($days <= 30) {
                $reminders[] = [
                    'level' => $days <= 7 ? 'warning' : 'info',
                    'title' => 'Period ' . $period['label'] . ' closes in ' . $days . ' day(s)',
                    'detail' => 'Data tables for this period are due by ' . $period['ends_on'] . '.',
                    'url' => site_url('data-forms?period_id=' . $period['id']),
                ];
            }
        }

        // Required tables the signed-in office has not sent yet.
        if (in_array($role, ['office_submitter', 'office_data_steward'], true) && (int) ($user['office_id'] ?? 0) > 0) {
            $officeId = (int) $user['office_id'];
            $prefix = $db->DBPrefix;

            foreach ($periods as $period) {
                $sql = "SELECT COUNT(*) AS c FROM {$prefix}data_forms f
                    WHERE f.is_required = 1 AND f.status = 'active' AND f.owner_office_id = ?
                      AND NOT EXISTS (
                        SELECT 1 FROM {$prefix}form_submissions s
                        WHERE s.form_id = f.id AND s.period_id = ? AND s.office_id = ?
                          AND s.workflow_status IN ('submitted', 'validated', 'published')
                      )";
                $row = $db->query($sql, [$officeId, (int) $period['id'], $officeId])->getRowArray();
                $missing = (int) ($row['c'] ?? 0);
                if ($missing > 0) {
                    $reminders[] = [
                        'level' => 'warning',
                        'title' => $missing . ' required table(s) not sent yet',
                        'detail' => 'For ' . $period['label'] . ', from your office.',
                        'url' => site_url('data-forms?period_id=' . $period['id']),
                    ];
                }
            }
        }

        // Export requests waiting for the administrator or data protection officer.
        if (in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            $pending = (int) $db->table('export_approvals')->where('status', 'pending')->countAllResults();
            if ($pending > 0) {
                $reminders[] = [
                    'level' => 'warning',
                    'title' => $pending . ' export request(s) waiting',
                    'detail' => 'Confidential or restricted downloads need a decision.',
                    'url' => site_url('export-approvals'),
                ];
            }
        }

        // Tables that have sat in the review queue for more than a week.
        if (in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            $aging = (int) $db->table('form_submissions')
                ->whereIn('workflow_status', ['submitted', 'validated'])
                ->where('submitted_at <', date('Y-m-d H:i:s', strtotime('-7 days')))
                ->countAllResults();
            if ($aging > 0) {
                $reminders[] = [
                    'level' => 'danger',
                    'title' => $aging . ' table(s) have waited over 7 days',
                    'detail' => 'They need validation or publication in the review queue.',
                    'url' => site_url('data-forms/review'),
                ];
            }
        }

        return $reminders;
    }
}
