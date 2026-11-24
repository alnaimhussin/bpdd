<?php

namespace App\Commands;

use App\Libraries\Mailer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:remind
 *
 * Queues the email form of the dashboard reminders: closing periods with
 * unsent required tables, ageing review items and pending export approvals.
 */
class BpddRemind extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:remind';
    protected $description = 'Queue reminder emails for closing periods, missing tables and pending approvals.';

    public function run(array $params)
    {
        $db = db_connect();
        $mailer = new Mailer();
        $prefix = $db->DBPrefix;
        $queued = 0;

        $periods = $db->table('reporting_periods')->where('is_open', 1)->orderBy('ends_on')->get()->getResultArray();
        $offices = $db->table('offices')->where('is_active', 1)->get()->getResultArray();

        foreach ($periods as $period) {
            foreach ($offices as $office) {
                $sql = "SELECT COUNT(*) AS c FROM {$prefix}data_forms f
                    WHERE f.is_required = 1 AND f.status = 'active' AND f.owner_office_id = ?
                      AND NOT EXISTS (
                        SELECT 1 FROM {$prefix}form_submissions s
                        WHERE s.form_id = f.id AND s.period_id = ? AND s.office_id = ?
                          AND s.workflow_status IN ('submitted', 'validated', 'published')
                      )";
                $count = (int) ($db->query($sql, [$office['id'], $period['id'], $office['id']])->getRowArray()['c'] ?? 0);
                if ($count < 1) {
                    continue;
                }

                $users = $db->table('users')->select('email, full_name')
                    ->where('office_id', $office['id'])->where('is_active', 1)
                    ->whereIn('role', ['office_submitter', 'office_data_steward'])
                    ->get()->getResultArray();
                foreach ($users as $user) {
                    $mailer->queue(
                        (string) $user['email'],
                        'BPDD reminder: ' . $count . ' required table(s) for ' . $period['label'],
                        'Hello ' . $user['full_name'] . ",\n\n"
                        . $count . ' required data table(s) for ' . $period['label']
                        . ' (ends ' . $period['ends_on'] . ') have not been sent by ' . $office['name'] . ".\n\n"
                        . "Sign in to BPDD and complete them.\n"
                    );
                    $queued++;
                }
            }
        }

        $aging = (int) $db->table('form_submissions')
            ->whereIn('workflow_status', ['submitted', 'validated'])
            ->where('submitted_at <', date('Y-m-d H:i:s', strtotime('-7 days')))
            ->countAllResults();
        if ($aging > 0) {
            $reviewers = $db->table('users')->select('email')->where('is_active', 1)
                ->whereIn('role', ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'])
                ->get()->getResultArray();
            foreach ($reviewers as $reviewer) {
                $mailer->queue(
                    (string) $reviewer['email'],
                    'BPDD reminder: ' . $aging . ' table(s) waiting in review',
                    $aging . " data table(s) have been waiting more than seven days.\n\nOpen the review queue in BPDD.\n"
                );
                $queued++;
            }
        }

        $pending = (int) $db->table('export_approvals')->where('status', 'pending')->countAllResults();
        if ($pending > 0) {
            $approvers = $db->table('users')->select('email')->where('is_active', 1)
                ->whereIn('role', ['system_administrator', 'data_protection_officer'])
                ->get()->getResultArray();
            foreach ($approvers as $approver) {
                $mailer->queue(
                    (string) $approver['email'],
                    'BPDD reminder: ' . $pending . ' export request(s) waiting',
                    $pending . " export approval request(s) are waiting for a decision.\n\nOpen Export approvals in BPDD.\n"
                );
                $queued++;
            }
        }

        CLI::write('Queued ' . $queued . ' reminder email(s).');

        return EXIT_SUCCESS;
    }
}
