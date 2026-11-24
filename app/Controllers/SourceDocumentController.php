<?php

namespace App\Controllers;

use App\Libraries\ObservationAccess;

/**
 * Source documents attached to an observation. Files live outside the web
 * root under writable/uploads/source-documents and are served only to an
 * account that may see the observation.
 */
class SourceDocumentController extends BaseController
{
    private const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'png', 'jpg', 'jpeg'];
    private const MAX_MB = 10;

    public function upload(int $observationId)
    {
        $observation = $this->observation($observationId);
        if (! $observation || ! $this->mayAttach($observation)) {
            return redirect()->back()->with('error', 'You cannot attach a document to that observation.');
        }

        if (! $this->validate([
            'source_title' => 'required|max_length[255]',
            'source_agency' => 'permit_empty|max_length[190]',
            'source_url' => 'permit_empty|max_length[1000]',
        ])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $url = trim((string) $this->request->getPost('source_url'));
        if ($url !== '') {
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                return redirect()->back()->with('error', 'The source link must be a valid HTTP or HTTPS URL.');
            }
        }

        $file = $this->request->getFile('document');
        $storagePath = null;
        $original = null;
        $mime = null;
        $size = null;

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if ($file->getSizeByUnit('mb') > self::MAX_MB) {
                return redirect()->back()->with('error', 'That file is larger than the ' . self::MAX_MB . ' MB this upload accepts.');
            }

            $extension = strtolower((string) $file->getClientExtension());
            if (! in_array($extension, self::EXTENSIONS, true)) {
                return redirect()->back()->with('error', 'Allowed source files: ' . implode(', ', self::EXTENSIONS) . '.');
            }

            $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'source-documents';
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                return redirect()->back()->with('error', 'The source-document folder could not be created.');
            }

            $stored = bin2hex(random_bytes(16)) . '.' . $extension;
            $file->move($directory, $stored);

            $storagePath = 'source-documents/' . $stored;
            $original = $file->getClientName();
            $mime = $file->getClientMimeType();
            $size = $file->getSize();
        }

        if ($storagePath === null && $url === '') {
            return redirect()->back()->with('error', 'Attach a file or give a source link.');
        }

        db_connect()->table('source_documents')->insert([
            'observation_id' => $observationId,
            'source_title' => trim((string) $this->request->getPost('source_title')),
            'source_agency' => trim((string) $this->request->getPost('source_agency')) ?: null,
            'source_url' => $url !== '' ? $url : null,
            'storage_path' => $storagePath,
            'original_filename' => $original,
            'mime_type' => $mime,
            'file_size' => $size,
            'classification' => (string) $observation['classification'],
            'uploaded_by' => (int) ($this->currentUser()['id'] ?? 0) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) db_connect()->insertID();
        $this->audit('attach_source', 'indicator_observation', $observationId, ['document_id' => $id]);

        return redirect()->to(site_url('observations/' . $observationId) . '#documents')->with('message', 'Source document attached.');
    }

    public function download(int $documentId)
    {
        $document = $this->document($documentId);
        if (! $document) {
            return $this->notFound();
        }

        $path = $this->filePath($document);
        if ($path === null || ! is_file($path)) {
            return $this->notFound();
        }

        return $this->response
            ->setHeader('Content-Type', $document['mime_type'] ?: 'application/octet-stream')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $this->safeName((string) ($document['original_filename'] ?? 'source-document')) . '"')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody((string) file_get_contents($path));
    }

    public function delete(int $documentId)
    {
        $document = $this->document($documentId);
        if (! $document) {
            return $this->notFound();
        }

        $observation = $this->observation((int) ($document['observation_id'] ?? 0));
        if (! $observation || ! ObservationAccess::canView($observation, $this->currentUser())) {
            return $this->notFound();
        }

        $user = $this->currentUser();
        $mayDelete = (int) ($document['uploaded_by'] ?? 0) === (int) ($user['id'] ?? 0)
            || in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true);
        if (! $mayDelete) {
            return redirect()->back()->with('error', 'Only the uploader or an administrator may remove this document.');
        }

        $path = $this->filePath($document);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
        db_connect()->table('source_documents')->where('id', $documentId)->delete();
        $this->audit('remove_source', 'indicator_observation', (int) ($document['observation_id'] ?? 0), ['document_id' => $documentId]);

        return redirect()->to(site_url('observations/' . (int) $document['observation_id']) . '#documents')->with('message', 'Source document removed.');
    }

    /** A document may be attached by anyone who can see the record and contributes to it. */
    private function mayAttach(array $observation): bool
    {
        $user = $this->currentUser();
        if (! ObservationAccess::canView($observation, $user)) {
            return false;
        }

        return in_array($user['role'] ?? '', [
            'system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver',
            'office_submitter', 'office_data_steward',
        ], true);
    }

    private function observation(int $id): ?array
    {
        $row = db_connect()->table('indicator_observations')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    private function document(int $id): ?array
    {
        $row = db_connect()->table('source_documents')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    /** Resolve a stored path and keep it inside writable/uploads. */
    private function filePath(array $document): ?string
    {
        $relative = ltrim((string) ($document['storage_path'] ?? ''), '/\\');
        if ($relative === '') {
            return null;
        }

        $base = realpath(WRITEPATH . 'uploads');
        $path = realpath(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $relative);
        if ($base === false || $path === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($name)) ?: 'source-document';

        return $name;
    }

    private function notFound()
    {
        return service('response')->setStatusCode(404)->setBody('Document not found.');
    }
}
