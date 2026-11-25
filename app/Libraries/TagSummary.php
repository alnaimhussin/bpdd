<?php

namespace App\Libraries;

/**
 * Cross-cutting tag totals for dashboards, the summary report and print views.
 */
final class TagSummary
{
    /** @return list<array<string, mixed>> */
    public static function rows($db): array
    {
        $tags = $db->prefixTable('cross_cutting_tags');
        $indicatorTags = $db->prefixTable('indicator_tags');
        $observations = $db->prefixTable('indicator_observations');

        $sql = "SELECT t.id, t.code, t.name,
                       COUNT(DISTINCT it.indicator_id) AS indicators,
                       (SELECT COUNT(*) FROM {$observations} o
                          JOIN {$indicatorTags} it2 ON it2.indicator_id = o.indicator_id
                         WHERE it2.tag_id = t.id) AS observations,
                       (SELECT COUNT(*) FROM {$observations} o2
                          JOIN {$indicatorTags} it3 ON it3.indicator_id = o2.indicator_id
                         WHERE it3.tag_id = t.id AND o2.workflow_status = 'published') AS published_observations
                FROM {$tags} t
                LEFT JOIN {$indicatorTags} it ON it.tag_id = t.id
                GROUP BY t.id, t.code, t.name
                ORDER BY t.name";

        return $db->query($sql)->getResultArray();
    }
}
