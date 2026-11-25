<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Register of PDPFP/PDIP maps. Each record carries its source page and an
 * optional uploaded image; images live outside the web root and are served
 * through an authenticated route.
 */
class MapController extends BaseController
{
    private const TYPES = ['location', 'thematic', 'hazard', 'exposure', 'risk', 'land_use', 'facilities', 'other'];

    public function index()
    {
        $db = db_connect();
        $editId = (int) ($this->request->getGet('edit') ?? 0);
        $edit = $editId > 0 ? $db->table('maps')->where('id', $editId)->get()->getRowArray() : null;

        return view('admin/maps/index', [
            'title' => 'Maps',
            'user' => $this->currentUser(),
            'maps' => $db->table('maps m')
                ->select('m.*, s.name AS sector_name')
                ->join('sectors s', 's.id = m.sector_id', 'left')
                ->orderBy('m.code', 'ASC')
                ->get()->getResultArray(),
            'sectors' => $db->table('sectors')->where('is_active', 1)->orderBy('sort_order')->get()->getResultArray(),
            'subsectors' => $db->table('sub_sectors')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'offices' => $db->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->where('is_active', 1)->whereIn('level', ['province', 'city', 'municipality'])->orderBy('level')->orderBy('name')->get()->getResultArray(),
            'types' => self::TYPES,
            'edit' => $edit,
        ]);
    }

    public function store()
    {
        $data = $this->validated();
        if ($data === null) {
            return redirect()->back()->withInput();
        }

        $db = db_connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($db->table('maps')->where('code', $code)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That map code already exists.');
        }

        $image = $this->saveImage();
        if ($image === false) {
            return redirect()->back()->withInput();
        }

        $data['code'] = $code;
        $data['image_path'] = $image['path'] ?? null;
        $data['image_mime'] = $image['mime'] ?? null;
        $data['created_by'] = $this->currentUser()['id'] ?? null;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $db->table('maps')->insert($data);
        $id = (int) $db->insertID();
        $this->audit('create', 'map', $id, ['code' => $code]);

        return redirect()->to(site_url('admin/maps'))->with('message', 'Map added.');
    }

    public function update(int $id)
    {
        $db = db_connect();
        $row = $db->table('maps')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(site_url('admin/maps'))->with('error', 'Map not found.');
        }

        $data = $this->validated();
        if ($data === null) {
            return redirect()->back()->withInput();
        }
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($db->table('maps')->where('code', $code)->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That map code already exists.');
        }

        $image = $this->saveImage();
        if ($image === false) {
            return redirect()->back()->withInput();
        }

        $data['code'] = $code;
        $data['updated_at'] = date('Y-m-d H:i:s');
        if ($image !== null) {
            $this->removeImage((string) ($row['image_path'] ?? ''));
            $data['image_path'] = $image['path'];
            $data['image_mime'] = $image['mime'];
        }
        $db->table('maps')->where('id', $id)->update($data);
        $this->audit('update', 'map', $id, ['code' => $code]);

        return redirect()->to(site_url('admin/maps'))->with('message', 'Map updated.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $row = $db->table('maps')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->removeImage((string) ($row['image_path'] ?? ''));
            $db->table('maps')->where('id', $id)->delete();
            $this->audit('delete', 'map', $id, ['code' => $row['code']]);
        }

        return redirect()->to(site_url('admin/maps'))->with('message', 'Map removed.');
    }

    public function image(int $id): ResponseInterface
    {
        $row = db_connect()->table('maps')->where('id', $id)->get()->getRowArray();
        $path = (string) ($row['image_path'] ?? '');
        $full = $path !== '' ? WRITEPATH . 'uploads/' . $path : '';
        if ($row === null || $path === '' || ! is_file($full)) {
            return $this->response->setStatusCode(404)->setBody('Map image not found.');
        }

        return $this->response
            ->setHeader('Content-Type', (string) ($row['image_mime'] ?: 'application/octet-stream'))
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setBody((string) file_get_contents($full));
    }

    private function validated(): ?array
    {
        $rules = [
            'code' => 'required|max_length[40]|regex_match[/^[A-Za-z0-9_.-]+$/]',
            'title' => 'required|max_length[200]',
            'map_type' => 'permit_empty|in_list[' . implode(',', self::TYPES) . ']',
            'sector_id' => 'permit_empty|is_natural_no_zero',
            'sub_sector_id' => 'permit_empty|is_natural_no_zero',
            'office_id' => 'permit_empty|is_natural_no_zero',
            'geographic_unit_id' => 'permit_empty|is_natural_no_zero',
            'source_document' => 'permit_empty|max_length[190]',
            'source_page' => 'permit_empty|is_natural',
            'description' => 'permit_empty|max_length[5000]',
        ];
        if (! $this->validate($rules)) {
            session()->setFlashdata('error', implode(' ', $this->validator->getErrors()));

            return null;
        }

        return [
            'title' => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'sector_id' => (int) $this->request->getPost('sector_id') ?: null,
            'sub_sector_id' => (int) $this->request->getPost('sub_sector_id') ?: null,
            'office_id' => (int) $this->request->getPost('office_id') ?: null,
            'geographic_unit_id' => (int) $this->request->getPost('geographic_unit_id') ?: null,
            'map_type' => trim((string) $this->request->getPost('map_type')) ?: null,
            'source_document' => trim((string) $this->request->getPost('source_document')) ?: null,
            'source_page' => (int) $this->request->getPost('source_page') ?: null,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];
    }

    private function saveImage(): array|false|null
    {
        $file = $this->request->getFile('image');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid() || $file->hasMoved()) {
            session()->setFlashdata('error', 'The image could not be uploaded.');

            return false;
        }
        $mime = (string) $file->getMimeType();
        $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        if (! isset($extensions[$mime])) {
            session()->setFlashdata('error', 'Upload a PNG, JPEG or WebP image.');

            return false;
        }
        if ($file->getSize() > 8 * 1024 * 1024) {
            session()->setFlashdata('error', 'The image must be smaller than 8 MB.');

            return false;
        }
        $dir = WRITEPATH . 'uploads/maps';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($dir, $name);

        return ['path' => 'maps/' . $name, 'mime' => $mime];
    }

    private function removeImage(string $path): void
    {
        if ($path !== '' && is_file(WRITEPATH . 'uploads/' . $path)) {
            @unlink(WRITEPATH . 'uploads/' . $path);
        }
    }
}
