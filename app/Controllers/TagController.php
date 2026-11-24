<?php

namespace App\Controllers;

/**
 * Administration of cross-cutting tags and their assignment to indicators.
 * Tags are the lens used to slice the data bank (GAD, climate, DRRM, SDG...).
 */
class TagController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        $edit = null;
        $editId = (int) ($this->request->getGet('edit') ?? 0);
        if ($editId > 0) {
            $edit = $db->table('cross_cutting_tags')->where('id', $editId)->get()->getRowArray();
        }

        $tags = $db->table('cross_cutting_tags t')
            ->select('t.*, COUNT(it.id) AS indicator_count')
            ->join('indicator_tags it', 'it.tag_id = t.id', 'left')
            ->groupBy('t.id')
            ->orderBy('t.name', 'ASC')
            ->get()->getResultArray();

        $indicators = $db->table('indicators')->select('id, code, name')->orderBy('code', 'ASC')->get()->getResultArray();
        $selectedId = (int) ($this->request->getGet('indicator_id') ?? 0);
        $selectedTags = [];
        if ($selectedId > 0) {
            $selectedTags = array_map('intval', array_column(
                $db->table('indicator_tags')->select('tag_id')->where('indicator_id', $selectedId)->get()->getResultArray(),
                'tag_id'
            ));
        }

        $assignmentRows = $db->table('indicator_tags it')
            ->select('it.indicator_id, i.code AS indicator_code, i.name AS indicator_name, GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ", ") AS tag_names')
            ->join('indicators i', 'i.id = it.indicator_id')
            ->join('cross_cutting_tags t', 't.id = it.tag_id')
            ->groupBy('it.indicator_id, i.code, i.name')
            ->orderBy('i.code', 'ASC')
            ->get()->getResultArray();

        return view('admin/tags/index', [
            'title' => 'Cross-cutting tags',
            'user' => $this->currentUser(),
            'tags' => $tags,
            'edit' => $edit,
            'indicators' => $indicators,
            'selectedId' => $selectedId,
            'selectedTags' => $selectedTags,
            'assignmentRows' => $assignmentRows,
        ]);
    }

    public function create()
    {
        if (! $this->validateTag()) {
            return redirect()->to(site_url('admin/tags'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = db_connect();
        $db->table('cross_cutting_tags')->insert([
            'code' => $this->code(),
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('create_tag', 'cross_cutting_tag', (int) $db->insertID(), ['code' => $this->code()]);

        return redirect()->to(site_url('admin/tags'))->with('message', 'Tag added.');
    }

    public function update(int $id)
    {
        $db = db_connect();
        $tag = $db->table('cross_cutting_tags')->where('id', $id)->get()->getRowArray();
        if (! $tag) {
            return redirect()->to(site_url('admin/tags'))->with('error', 'That tag does not exist.');
        }

        if (! $this->validateTag($id)) {
            return redirect()->to(site_url('admin/tags?edit=' . $id))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db->table('cross_cutting_tags')->where('id', $id)->update([
            'code' => $this->code(),
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('update_tag', 'cross_cutting_tag', $id, ['code' => $this->code()]);

        return redirect()->to(site_url('admin/tags'))->with('message', 'Tag updated.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $tag = $db->table('cross_cutting_tags')->where('id', $id)->get()->getRowArray();
        if (! $tag) {
            return redirect()->to(site_url('admin/tags'))->with('error', 'That tag does not exist.');
        }

        $used = $db->table('indicator_tags')->where('tag_id', $id)->countAllResults();
        $db->table('cross_cutting_tags')->where('id', $id)->delete();
        $this->audit('delete_tag', 'cross_cutting_tag', $id, ['code' => $tag['code'], 'detached' => $used]);

        return redirect()->to(site_url('admin/tags'))->with('message', $used > 0
            ? 'Tag removed and detached from ' . $used . ' indicator assignment(s).'
            : 'Tag removed.');
    }

    public function assign()
    {
        $db = db_connect();
        $indicatorId = (int) $this->request->getPost('indicator_id');
        $indicator = $db->table('indicators')->where('id', $indicatorId)->get()->getRowArray();
        if (! $indicator) {
            return redirect()->to(site_url('admin/tags'))->with('error', 'Choose an indicator.');
        }

        $tagIds = array_values(array_unique(array_map('intval', (array) $this->request->getPost('tag_ids'))));
        $valid = $tagIds === [] ? [] : array_map('intval', array_column(
            $db->table('cross_cutting_tags')->select('id')->whereIn('id', $tagIds)->get()->getResultArray(),
            'id'
        ));

        $db->table('indicator_tags')->where('indicator_id', $indicatorId)->delete();
        foreach ($valid as $tagId) {
            $db->table('indicator_tags')->insert([
                'indicator_id' => $indicatorId,
                'tag_id' => $tagId,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $this->audit('assign_tags', 'indicator', $indicatorId, ['tags' => $valid]);

        return redirect()->to(site_url('admin/tags?indicator_id=' . $indicatorId))
            ->with('message', count($valid) . ' tag(s) assigned to ' . $indicator['code'] . '.');
    }

    private function validateTag(?int $ignoreId = null): bool
    {
        $rules = [
            'code' => 'required|max_length[50]|regex_match[/^[A-Za-z0-9_]+$/]',
            'name' => 'required|max_length[140]',
            'description' => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return false;
        }

        $db = db_connect();
        $existing = $db->table('cross_cutting_tags')->where('code', $this->code());
        if ($ignoreId !== null) {
            $existing->where('id !=', $ignoreId);
        }
        if ($existing->countAllResults() > 0) {
            $this->validator->setError('code', 'That code is already used by another tag.');

            return false;
        }

        return true;
    }

    private function code(): string
    {
        return strtoupper(trim((string) $this->request->getPost('code')));
    }
}
