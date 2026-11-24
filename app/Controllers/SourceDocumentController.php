<?php

namespace App\Controllers;

use App\Libraries\DataFormAccess;
use App\Libraries\ObservationAccess;
use App\Libraries\ProjectAccess;

/**
 * Source documents attached to an observation or a data-table submission.
 * Files live outside the web root under writable/uploads/source-documents and
 * are served only to an account that may see the parent record.
 */
class SourceDocumentController extends BaseController
{
    private const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'png', 'jpg', 'jpeg'];
    private const MAX_MB = 10;

    public function upload(int $observationId)
    {
        $observation = $this->observation($observationId);
        if (! $observation || ! ObservationAccess::canView($observation, $this->currentUser())) {
            return redirect()->back()->with('error', 'You cannot attach a document to that observation.');
        }

        $error = $this->store($observationId, null, null, (string) $observation['classification'], 'indicator_observation');
        if ($error !== '') {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('message', 'Source document attached.');
    }

    public function uploadForSubmission(int $submissionId)
    {
        $submission = $this->submission($submissionId);
        if (! $submission || ! DataFormAccess::canAttach($submission, $this->currentUser())) {
            return redirect()->back()->with('error', 'You cannot attach a document to that table.');
        }

        $error = $this->store(null, $submissionId, null, (string) $submission['classification'], 'form_submission');
        if ($error !== '') {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('message', 'Source document attached.');
    }

    public function uploadForProject(int $projectId)
    {
        $project = $this->project($projectId);
        if (! $project || ! ProjectAccess::canAttach($project, $this->currentUser())) {
            return redirect()->back()->with('error', 'You cannot attach a document to that project.');
        }

        $error = $this->store(null, null, $projectId, (string) $project['classification'], 'project');
        if ($error !== '') {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with('message', 'Source document attached.');
    }
    public function download(int $documentId)
    {
        $document = $this->document($documentId);
        if (! $document || ! $this->canSee($document)) {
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
        if (! $document || ! $this->canSee($document)) {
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
        $this->audit('remove_source', 'source_document', $documentId, [
            'observation_id' => $document['observation_id'] ?? null,
            'form_submission_id' => $document['form_submission_id'] ?? null,
        ]);

        return redirect()->back()->with('message', 'Source document removed.');
    }

    /** Validate, store the file and insert the row. Returns '' on success. */
    private function store(?int $observationId, ?int $submissionId, ?int $projectId, string $classification, string $entityType): string
    {
        if (! $this->validate([
            'source_title' => 'required|max_length[255]',
            'source_agency' => 'permit_empty|max_length[190]',
            'source_url' => 'permit_empty|max_length[1000]',
        ])) {
            return implode(' ', $this->validator->getErrors());
        }

        $url = trim((string) $this->request->getPost('source_url'));
        if ($url !== '') {
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                return 'The source link must be a valid HTTP or HTTPS URL.';
            }
        }

        $file = $this->request->getFile('document');
        $storagePath = null;
        $original = null;
        $mime = null;
        $size = null;

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if ($file->getSizeByUnit('mb') > self::MAX_MB) {
                return 'That file is larger than the ' . self::MAX_MB . ' MB this upload accepts.';
            }

            $extension = strtolower((string) $file->getClientExtension());
            if (! in_array($extension, self::EXTENSIONS, true)) {
                return 'Allowed source files: ' . implode(', ', self::EXTENSIONS) . '.';
            }

            $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'source-documents';
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                return 'The source-document folder could not be created.';
            }

            $stored = bin2hex(random_bytes(16)) . '.' . $extension;
            $file->move($directory, $stored);

            $storagePath = 'source-documents/' . $stored;
            $original = $file->getClientName();
            $mime = $file->getClientMimeType();
            $size = $file->getSize();
        }

        if ($storagePath === null && $url === '') {
            return 'Attach a file or give a source link.';
        }

        $db = db_connect();
        $db->table('source_documents')->insert([
            'observation_id' => $observationId,
            'form_submission_id' => $submissionId,
            'project_id' => $projectId,
            'source_title' => trim((string) $this->request->getPost('source_title')),
            'source_agency' => trim((string) $this->request->getPost('source_agency')) ?: null,
            'source_url' => $url !== '' ? $url : null,
            'storage_path' => $storagePath,
            'original_filename' => $original,
            'mime_type' => $mime,
            'file_size' => $size,
            'classification' => $classification,
            'uploaded_by' => (int) ($this->currentUser()['id'] ?? 0) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit('attach_source', $entityType, (int) ($observationId ?? $submissionId ?? $projectId), ['document_id' => (int) $db->insertID()]);

        return '';
    }

    /** Whether the signed-in account may see the record this document belongs to. */
    private function canSee(array $document): bool
    {
        $user = $this->currentUser();

        if (! empty($document['observation_id'])) {
            $observation = $this->observation((int) $document['observation_id']);

            return $observation !== null && ObservationAccess::canView($observation, $user);
        }
        if (! empty($document['form_submission_id'])) {
            $submission = $this->submission((int) $document['form_submission_id']);

            return $submission !== null && DataFormAccess::canViewSubmission($submission, $user);
        }
        if (! empty($document['project_id'])) {
            $project = $this->project((int) $document['project_id']);

            return $project !== null && ProjectAccess::canView($project, $user);
        }

        return false;
    }

    private function observation(int $id): ?array
    {
        $row = db_connect()->table('indicator_observations')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    private function submission(int $id): ?array
    {
        $row = db_connect()->table('form_submissions s')
            ->select('s.*, f.code AS form_code, f.title AS form_title')
            ->join('data_forms f', 'f.id = s.form_id')
            ->where('s.id', $id)
            ->get()->getRowArray();

        return $row ?: null;
    }

    private function project(int $id): ?array
    {
        $row = db_connect()->table('projects')->where('id', $id)->get()->getRowArray();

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
        return preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($name)) ?: 'source-document';
    }

    private function notFound()
    {
        return service('response')->setStatusCode(404)->setBody('Document not found.');
    }
}
