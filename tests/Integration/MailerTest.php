<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\Mailer;

/**
 * The notification outbox keeps messages when SMTP is not configured.
 *
 * @internal
 */
final class MailerTest extends DataTablesDatabaseCase
{
    protected function tearDown(): void
    {
        $this->db->table('mail_outbox')->where('to_email', 'tst_mail@example.test')->delete();
        parent::tearDown();
    }

    public function testMessageIsQueuedAndKeptWhenSmtpIsMissing(): void
    {
        $mailer = new Mailer();

        $id = $mailer->queue('tst_mail@example.test', 'TEST subject', 'TEST body');
        $row = $this->db->table('mail_outbox')->where('id', $id)->get()->getRowArray();

        $this->assertSame('queued', $row['status']);
        $this->assertSame(0, (int) $row['attempts']);

        if ($mailer->configured()) {
            $this->markTestSkipped('SMTP is configured in this environment; the queue-only path cannot be asserted.');
        }

        $this->assertFalse($mailer->deliver($id));
        $row = $this->db->table('mail_outbox')->where('id', $id)->get()->getRowArray();
        $this->assertSame('queued', $row['status']);
        $this->assertSame(1, (int) $row['attempts']);
        $this->assertStringContainsString('not configured', (string) $row['error']);
    }

    public function testProcessReportsQueuedMessages(): void
    {
        $mailer = new Mailer();
        $mailer->queue('tst_mail@example.test', 'TEST process', 'TEST body');

        if ($mailer->configured()) {
            $this->markTestSkipped('SMTP is configured in this environment.');
        }

        $counts = $mailer->process(10);
        $this->assertGreaterThanOrEqual(1, $counts['queued'] + $counts['sent']);
    }
}
