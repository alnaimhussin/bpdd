<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\MailSettings;

/**
 * SMTP settings round trip: the password is encrypted at rest and decrypts.
 *
 * @internal
 */
final class MailSettingsTest extends DataTablesDatabaseCase
{
    protected function tearDown(): void
    {
        $this->db->table('mail_settings')->where('id', 1)->delete();
        parent::tearDown();
    }

    public function testSettingsAndPasswordRoundTrip(): void
    {
        $settings = new MailSettings();
        $settings->save([
            'enabled' => true,
            'host' => 'smtp.example.test',
            'port' => '587',
            'username' => 'mailer',
            'crypto' => 'tls',
            'from_email' => 'no-reply@example.test',
            'from_name' => 'BPDD',
        ], 'secret-pass');

        $row = $this->db->table('mail_settings')->where('id', 1)->get()->getRowArray();
        $this->assertNotEmpty($row['password_enc']);
        $this->assertStringNotContainsString('secret-pass', (string) $row['password_enc']);

        $values = $settings->values();
        $this->assertSame('smtp.example.test', $values['host']);
        $this->assertSame('secret-pass', $values['password']);
        $this->assertTrue($settings->enabled());
    }

    public function testBlankPasswordKeepsTheStoredOne(): void
    {
        $settings = new MailSettings();
        $settings->save(['enabled' => true, 'host' => 'smtp.example.test', 'port' => 587, 'crypto' => 'tls'], 'first-pass');
        $settings->save(['enabled' => true, 'host' => 'smtp2.example.test', 'port' => 587, 'crypto' => 'tls'], '');

        $values = $settings->values();
        $this->assertSame('smtp2.example.test', $values['host']);
        $this->assertSame('first-pass', $values['password']);
    }
}
