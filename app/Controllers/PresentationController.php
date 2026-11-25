<?php

namespace App\Controllers;

/**
 * The BPDD briefing as a web presentation. A page of its own, without the app
 * chrome, so the slides get the whole screen.
 */
class PresentationController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $units = $db->table('geographic_units')->where('is_active', 1)->countAllResults();
        $drawn = $db->table('geographic_units')->where('is_active', 1)->where('geometry_json IS NOT NULL', null, false)->countAllResults();

        return view('presentation/index', [
            'title' => 'BPDD Presentation',
            'counts' => [
                'sectors' => $db->table('sectors')->where('is_active', 1)->countAllResults(),
                'indicators' => $db->table('indicators')->where('is_active', 1)->countAllResults(),
                'observations' => $db->table('indicator_observations')->countAllResults(),
                'tables' => $db->table('data_forms')->countAllResults(),
                'submissions' => $db->table('form_submissions')->countAllResults(),
                'rows' => $db->table('form_rows')->countAllResults(),
                'maps' => $db->table('maps')->countAllResults(),
                'map_images' => $db->table('maps')->where('image_path IS NOT NULL', null, false)->countAllResults(),
                'units' => $units,
                'drawn' => $drawn,
                'users' => $db->table('users')->where('is_active', 1)->countAllResults(),
                'tags' => $db->table('cross_cutting_tags')->countAllResults(),
                'tagged_indicators' => $db->table('indicator_tags')->select('COUNT(DISTINCT indicator_id) AS total')->get()->getRowArray()['total'] ?? 0,
            ],
        ]);
    }
}
