<?php

namespace App\Libraries;

/**
 * Export requests for confidential and restricted data. An approval covers
 * one dataset (and one table, where relevant) for seven days.
 */
final class ExportApprovals
{
    public const DATASETS = ['restricted_observations', 'data_table'];
    private const VALID_DAYS = 7;

    public function approvedFor(int $userId, string $dataset, ?int $resourceId): bool
    {
        if (! in_array($dataset, self::DATASETS, true)) {
            return false;
        }

        $query = db_connect()->table('export_approvals')
            ->where('requester_id', $userId)
            ->where('dataset', $dataset)
            ->where('status', 'approved')
            ->where('decided_at >=', date('Y-m-d H:i:s', strtotime('-' . self::VALID_DAYS . ' days')));

        if ($resourceId === null) {
            $query->where('resource_id IS NULL');
        } else {
            $query->where('resource_id', $resourceId);
        }

        return $query->countAllResults() > 0;
    }

    public function request(int $userId, string $dataset, ?int $resourceId, string $justification): int
    {
        $db = db_connect();
        $db->table('export_approvals')->insert([
            'requester_id' => $userId,
            'dataset' => $dataset,
            'resource_id' => $resourceId,
            'justification' => $justification,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    public function decide(int $id, int $approverId, bool $approve, string $note = ''): bool
    {
        $db = db_connect();
        $request = $db->table('export_approvals')->where('id', $id)->where('status', 'pending')->get()->getRowArray();
        if (! $request) {
            return false;
        }

        $db->table('export_approvals')->where('id', $id)->update([
            'status' => $approve ? 'approved' : 'rejected',
            'decided_by' => $approverId,
            'decided_at' => date('Y-m-d H:i:s'),
            'note' => $note !== '' ? $note : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
