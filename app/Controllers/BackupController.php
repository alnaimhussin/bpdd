<?php

namespace App\Controllers;

use App\Libraries\Backup;

/**
 * Administrator-only backup register. Restoring is deliberately CLI-only.
 */
class BackupController extends BaseController
{
    private Backup $backup;

    public function __construct()
    {
        $this->backup = new Backup();
    }

    public function index()
    {
        return view('admin/backups/index', [
            'title' => 'Backups',
            'user' => $this->currentUser(),
            'backups' => $this->backup->list(),
            'keep' => max(1, (int) env('backup.keep', 10)),
            'directory' => $this->backup->directory(),
        ]);
    }

    public function create()
    {
        try {
            $result = $this->backup->create();
        } catch (\Throwable $e) {
            return redirect()->to(site_url('admin/backups'))->with('error', 'Backup failed: ' . $e->getMessage());
        }

        $this->audit('create_backup', 'backup', null, ['file' => $result['file'], 'rows' => $result['rows']]);

        return redirect()->to(site_url('admin/backups'))->with('message',
            'Backup created: ' . $result['file'] . ' (' . number_format($result['size'] / 1024, 1) . ' KB).');
    }

    public function download(string $name)
    {
        $path = $this->backup->path($name);
        if ($path === null) {
            return service('response')->setStatusCode(404)->setBody('Backup not found.');
        }

        $this->audit('download_backup', 'backup', null, ['file' => basename($path)]);

        return $this->response
            ->setHeader('Content-Type', 'application/zip')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($path) . '"')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody((string) file_get_contents($path));
    }

    public function delete(string $name)
    {
        if (! $this->backup->delete($name)) {
            return redirect()->to(site_url('admin/backups'))->with('error', 'That backup does not exist.');
        }

        $this->audit('delete_backup', 'backup', null, ['file' => basename($name)]);

        return redirect()->to(site_url('admin/backups'))->with('message', 'Backup deleted.');
    }
}
