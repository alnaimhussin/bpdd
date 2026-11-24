<?php

namespace Tests\Unit;

use App\Libraries\RestrictedVault;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Round-trip and disabled behaviour of the restricted-data vault.
 *
 * @internal
 */
final class RestrictedVaultTest extends CIUnitTestCase
{
    private array $previous = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = [
            'restricted.encrypt' => getenv('restricted.encrypt'),
            'restricted.key' => getenv('restricted.key'),
        ];
        putenv('restricted.encrypt=true');
        putenv('restricted.key=' . base64_encode(str_repeat('k', 32)));
    }

    protected function tearDown(): void
    {
        foreach ($this->previous as $name => $value) {
            $value === false ? putenv($name) : putenv($name . '=' . $value);
        }
        parent::tearDown();
    }

    public function testRestrictedValuesAreSealedAndRevealed(): void
    {
        $vault = new RestrictedVault();
        $row = [
            'classification' => 'restricted', 'numeric_value' => '123.5',
            'source_name' => 'Secret source', 'source_url' => 'https://example.test',
            'quality_note' => 'Sensitive note',
        ];

        $sealed = $vault->sealObservation($row);
        $this->assertSame(1, $sealed['is_encrypted']);
        $this->assertNull($sealed['numeric_value']);
        $this->assertSame('', $sealed['source_name']);
        $this->assertNotEmpty($sealed['encrypted_payload']);
        $this->assertStringNotContainsString('Secret source', $sealed['encrypted_payload']);

        $revealed = $vault->revealRow($sealed + ['id' => 1]);
        $this->assertSame('123.5', $revealed['numeric_value']);
        $this->assertSame('Secret source', $revealed['source_name']);
        $this->assertSame('Sensitive note', $revealed['quality_note']);
    }

    public function testNonRestrictedRowsAndDisabledVaultPassThrough(): void
    {
        $vault = new RestrictedVault();
        $row = ['classification' => 'internal', 'numeric_value' => '5', 'source_name' => 'Public'];

        $this->assertSame($row, $vault->sealObservation($row));

        putenv('restricted.encrypt=false');
        $restricted = ['classification' => 'restricted', 'numeric_value' => '5', 'source_name' => 'X'];
        $this->assertSame($restricted, (new RestrictedVault())->sealObservation($restricted));
    }

    public function testSnapshotsRoundTrip(): void
    {
        $vault = new RestrictedVault();
        $snapshot = ['numeric_value' => '9', 'source_name' => 'Hidden'];

        $sealed = $vault->sealSnapshot($snapshot, 'restricted');
        $this->assertStringNotContainsString('Hidden', $sealed);
        $this->assertSame($snapshot, $vault->revealSnapshotJson($sealed));

        $plain = $vault->sealSnapshot($snapshot, 'internal');
        $this->assertSame($snapshot, $vault->revealSnapshotJson($plain));
    }
}
