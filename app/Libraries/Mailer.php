<?php

namespace App\Libraries;

use CodeIgniter\Email\Email;

/**
 * Notification outbox. Every message is stored first, then delivery is
 * attempted when SMTP is configured; otherwise it stays queued for the
 * bpdd:mail command or an administrator to retry.
 */
final class Mailer
{
    public function queue(string $to, string $subject, string $body): int
    {
        $db = db_connect();
        $db->table('mail_outbox')->insert([
            'to_email' => trim($to),
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
            'attempts' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    public function send(string $to, string $subject, string $body): bool
    {
        return $this->deliver($this->queue($to, $subject, $body));
    }

    public function deliver(int $id): bool
    {
        $db = db_connect();
        $row = $db->table('mail_outbox')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return false;
        }
        if ($row['status'] === 'sent') {
            return true;
        }

        if (! $this->configured()) {
            $db->table('mail_outbox')->where('id', $id)->update([
                'error' => 'SMTP is not configured; the message stays queued.',
                'attempts' => (int) $row['attempts'] + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return false;
        }

        try {
            $settings = (new MailSettings())->values();
            $email = $this->emailer();
            $email->clear(true);
            $email->setFrom($settings['from_email'] ?: 'no-reply@bpdd.local', $settings['from_name'] ?: 'BPDD');
            $email->setTo($row['to_email']);
            $email->setSubject($row['subject']);
            $email->setMessage($row['body']);
            $sent = $email->send(false);
            $error = $sent ? null : strip_tags($email->printDebugger(['headers']));
        } catch (\Throwable $e) {
            $sent = false;
            $error = $e->getMessage();
        }

        $db->table('mail_outbox')->where('id', $id)->update([
            'status' => $sent ? 'sent' : 'queued',
            'error' => $sent ? null : mb_substr((string) $error, 0, 500),
            'attempts' => (int) $row['attempts'] + 1,
            'sent_at' => $sent ? date('Y-m-d H:i:s') : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $sent;
    }

    /** @return array{sent:int, queued:int, failed:int} */
    public function process(int $limit = 50): array
    {
        $db = db_connect();
        $rows = $db->table('mail_outbox')->where('status', 'queued')->orderBy('id')->limit($limit)->get()->getResultArray();
        $counts = ['sent' => 0, 'queued' => 0, 'failed' => 0];

        foreach ($rows as $row) {
            if ($this->deliver((int) $row['id'])) {
                $counts['sent']++;
                continue;
            }
            $fresh = $db->table('mail_outbox')->select('attempts')->where('id', (int) $row['id'])->get()->getRowArray();
            if ((int) ($fresh['attempts'] ?? 0) >= 5) {
                $db->table('mail_outbox')->where('id', (int) $row['id'])->update(['status' => 'failed']);
                $counts['failed']++;
            } else {
                $counts['queued']++;
            }
        }

        return $counts;
    }

    public function configured(): bool
    {
        return (new MailSettings())->enabled();
    }

    public function emailer(): Email
    {
        $settings = (new MailSettings())->values();
        $config = config('Email');
        $config->protocol = 'smtp';
        $config->SMTPHost = $settings['host'];
        $config->SMTPPort = $settings['port'];
        $config->SMTPUser = $settings['username'];
        $config->SMTPPass = $settings['password'];
        $config->SMTPCrypto = $settings['crypto'];
        $config->fromEmail = $settings['from_email'] ?: 'no-reply@bpdd.local';
        $config->fromName = $settings['from_name'] ?: 'BPDD';
        $config->mailType = 'text';

        return new Email($config);
    }
}
