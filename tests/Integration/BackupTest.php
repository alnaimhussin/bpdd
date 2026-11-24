<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\Backup;

/**
 * Backup archive creation, listing and deletion against the test database.
 *
 * @internal
 */
final class BackupTest extends DataTablesDatabaseCase
{
    private ?string $created = null;

    protected function tearDown(): void
    {
        if ($this->created !== null) {
            $path = (new Backup())->path($this->created);
            if ($path !== null) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function testCreateWritesSqlAndMetaAndListsTheArchive(): void
    {
        $backup = new Backup();
        $result = $backup->create();
        $this->created = $result['file'];

        $this->assertFileExists($result['path']);
        $this->assertGreaterThan(0, $result['size']);
        $this->assertGreaterThan(5, $result['tables']);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($result['path']) === true);
        $sql = (string) $zip->getFromName('database.sql');
        $meta = (string) $zip->getFromName('meta.json');
        $zip->close();

        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0', $sql);
        $this->assertNotFalse(json_decode($meta, true));

        $names = array_column($backup->list(), 'name');
        $this->assertContains($result['file'], $names);
    }

    public function testPathRejectsNamesOutsideTheBackupPattern(): void
    {
        $backup = new Backup();

        $this->assertNull($backup->path('../.env'));
        $this->assertNull($backup->path('bpdd-backup-nope.zip'));
    }

    public function testDeleteRemovesAnArchive(): void
    {
        $backup = new Backup();
        $result = $backup->create();
        $this->created = $result['file'];

        $this->assertTrue($backup->delete($result['file']));
        $this->assertNull((new Backup())->path($result['file']));
        $this->created = null;
    }
}
