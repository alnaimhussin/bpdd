<?php

namespace App\Libraries;

/**
 * SMTP configuration stored in the database, with .env as the fallback.
 * The password is encrypted with the application encryption key.
 */
final class MailSettings
{
    public function row(): ?array
    {
        $row = db_connect()->table('mail_settings')->where('id', 1)->get()->getRowArray();

        return $row ?: null;
    }

    public function enabled(): bool
    {
        $row = $this->row();
        if ($row !== null) {
            return (bool) $row['enabled'] && (string) ($row['host'] ?? '') !== '';
        }

        return (string) env('email.SMTPHost', '') !== '';
    }

    public function values(): array
    {
        $row = $this->row();
        if ($row !== null) {
            return [
                'host' => (string) ($row['host'] ?? ''),
                'port' => (int) ($row['port'] ?? 587),
                'username' => (string) ($row['username'] ?? ''),
                'password' => $this->password($row),
                'crypto' => (string) ($row['crypto'] ?? 'tls'),
                'from_email' => (string) ($row['from_email'] ?? ''),
                'from_name' => (string) ($row['from_name'] ?? ''),
            ];
        }

        return [
            'host' => (string) env('email.SMTPHost', ''),
            'port' => (int) env('email.SMTPPort', 587),
            'username' => (string) env('email.SMTPUser', ''),
            'password' => (string) env('email.SMTPPass', ''),
            'crypto' => (string) env('email.SMTPCrypto', 'tls'),
            'from_email' => (string) env('email.fromEmail', 'no-reply@bpdd.local'),
            'from_name' => (string) env('email.fromName', 'BPDD'),
        ];
    }

    public function save(array $data, ?string $password): void
    {
        $existing = $this->row();
        $payload = [
            'enabled' => ! empty($data['enabled']) ? 1 : 0,
            'host' => trim((string) $data['host']),
            'port' => (int) (($data['port'] ?? 0) ?: 587),
            'username' => trim((string) ($data['username'] ?? '')) ?: null,
            'crypto' => (string) (($data['crypto'] ?? '') ?: 'tls'),
            'from_email' => trim((string) ($data['from_email'] ?? '')) ?: null,
            'from_name' => trim((string) ($data['from_name'] ?? '')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($password !== null && $password !== '') {
            $payload['password_enc'] = base64_encode(service('encrypter')->encrypt($password));
        }

        if ($existing) {
            db_connect()->table('mail_settings')->where('id', 1)->update($payload);
        } else {
            db_connect()->table('mail_settings')->insert($payload + ['id' => 1]);
        }
    }

    private function password(array $row): string
    {
        if (empty($row['password_enc'])) {
            return '';
        }

        try {
            $decoded = base64_decode((string) $row['password_enc'], true);

            return $decoded === false ? '' : (string) service('encrypter')->decrypt($decoded);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
