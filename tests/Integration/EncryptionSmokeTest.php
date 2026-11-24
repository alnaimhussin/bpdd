<?php

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EncryptionSmokeTest extends CIUnitTestCase
{
    public function testEncrypterRoundTrips(): void
    {
        $encrypter = service('encrypter');
        $cipher = $encrypter->encrypt('hello');
        $this->assertNotSame('hello', $cipher);
        $this->assertSame('hello', $encrypter->decrypt($cipher));
    }
}
