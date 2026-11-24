<?php

namespace App\Libraries;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Database-and-uploads backups written under writable/backups. The dump is
 * plain SQL generated through the connection so no external mysqldump binary
 * is required.
 */
final class Backup
{
    public const PREFIX = 'bpdd-backup-';
    public const MARKER = "\n-- BPDD-SPLIT --\n";

    public function __construct()
    {
        $directory = $this->directory();
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException('The backup folder could not be created: ' . $directory);
        }
    }

    /** Create a backup archive and apply retention. */
    public function create(): array
    {
        $db = db_connect();
        $tables = $db->query('SHOW TABLES')->getResultArray();
        $names = [];
        foreach ($tables as $row) {
            $names[] = (string) array_values($row)[0];
        }

        $sql = "SET NAMES utf8mb4;\n" . self::MARKER . "SET FOREIGN_KEY_CHECKS=0;\n" . self::MARKER;
        $rowTotal = 0;

        foreach ($names as $table) {
            $create = $db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->getRowArray();
            $ddl = (string) ($create['Create Table'] ?? array_values($create)[1] ?? '');
            if ($ddl === '') {
                continue;
            }

            $sql .= 'DROP TABLE IF EXISTS `' . $table . "`;\n" . self::MARKER;
            $sql .= $ddl . ";\n" . self::MARKER;

            $rows = $db->query('SELECT * FROM `' . $table . '`')->getResultArray();
            $rowTotal += count($rows);
            foreach (array_chunk($rows, 100) as $chunk) {
                if ($chunk === []) {
                    continue;
                }
                $columns = array_keys($chunk[0]);
                $tuples = [];
                foreach ($chunk as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        $value = $row[$column] ?? null;
                        $values[] = $value === null ? 'NULL' : $db->escape($value);
                    }
                    $tuples[] = '(' . implode(', ', $values) . ')';
                }
                $sql .= 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES ' . implode(', ', $tuples) . ";\n" . self::MARKER;
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n" . self::MARKER;

        $name = self::PREFIX . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.zip';
        $path = $this->directory() . DIRECTORY_SEPARATOR . $name;
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('The backup archive could not be created.');
        }

        $zip->addFromString('database.sql', $sql);
        $zip->addFromString('meta.json', json_encode([
            'created_at' => date('c'),
            'database' => $db->getDatabase(),
            'tables' => count($names),
            'rows' => $rowTotal,
            'php' => PHP_VERSION,
            'app_env' => ENVIRONMENT,
        ], JSON_PRETTY_PRINT));

        $uploads = WRITEPATH . 'uploads';
        if (is_dir($uploads)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($uploads, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $absolute = $file->getPathname();
                if (str_starts_with($absolute, $uploads . DIRECTORY_SEPARATOR . 'backups')) {
                    continue;
                }
                $relative = substr($absolute, strlen($uploads) + 1);
                $zip->addFile($absolute, 'uploads/' . str_replace('\\', '/', $relative));
            }
        }
        $zip->close();

        $this->applyRetention();

        return [
            'file' => $name,
            'path' => $path,
            'size' => (int) filesize($path),
            'tables' => count($names),
            'rows' => $rowTotal,
        ];
    }

    /** @return list<array{name: string, size: int, created: int}> */
    public function list(): array
    {
        $files = glob($this->directory() . DIRECTORY_SEPARATOR . self::PREFIX . '*.zip') ?: [];
        $out = [];
        foreach ($files as $path) {
            $out[] = [
                'name' => basename($path),
                'size' => (int) filesize($path),
                'created' => (int) filemtime($path),
            ];
        }
        usort($out, static fn ($a, $b) => $b['created'] <=> $a['created']);

        return $out;
    }

    public function path(string $name): ?string
    {
        $name = basename($name);
        if (! preg_match('/^' . preg_quote(self::PREFIX, '/') . '[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.zip$/', $name)) {
            return null;
        }
        $path = $this->directory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public function delete(string $name): bool
    {
        $path = $this->path($name);
        if ($path === null) {
            return false;
        }

        return unlink($path);
    }

    /**
     * Restore a backup. A fresh safety backup is taken before anything is
     * dropped, then tables are recreated and uploads are merged in.
     */
    public function restore(string $name): array
    {
        $path = $this->path($name);
        if ($path === null) {
            throw new \RuntimeException('Backup not found: ' . $name);
        }

        $safety = $this->create();
        $temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bpdd_restore_' . bin2hex(random_bytes(6));
        if (! mkdir($temp, 0775, true) && ! is_dir($temp)) {
            throw new \RuntimeException('A temporary folder could not be created.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('The backup archive could not be opened.');
        }
        $zip->extractTo($temp);
        $zip->close();

        $sqlFile = $temp . DIRECTORY_SEPARATOR . 'database.sql';
        if (! is_file($sqlFile)) {
            throw new \RuntimeException('The archive has no database.sql.');
        }

        $db = db_connect();
        $statements = 0;
        foreach (preg_split('/\n-- BPDD-SPLIT --\n/', (string) file_get_contents($sqlFile)) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            $db->query($statement);
            $statements++;
        }

        $restoredFiles = 0;
        $uploads = $temp . DIRECTORY_SEPARATOR . 'uploads';
        if (is_dir($uploads)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($uploads, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $relative = substr($file->getPathname(), strlen($uploads) + 1);
                $target = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $relative;
                if (! is_dir(dirname($target))) {
                    mkdir(dirname($target), 0775, true);
                }
                copy($file->getPathname(), $target);
                $restoredFiles++;
            }
        }

        $this->removeDirectory($temp);

        return [
            'statements' => $statements,
            'files' => $restoredFiles,
            'safety' => $safety['file'],
        ];
    }

    public function directory(): string
    {
        return WRITEPATH . 'backups';
    }

    private function applyRetention(): void
    {
        $keep = max(1, (int) env('backup.keep', 10));
        $files = $this->list();
        foreach (array_slice($files, $keep) as $old) {
            @unlink($this->directory() . DIRECTORY_SEPARATOR . $old['name']);
        }
    }

    private function removeDirectory(string $directory): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
    }
}
