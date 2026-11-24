<?php

namespace App\Libraries;

/**
 * AES-256-GCM vault for restricted observation values.
 *
 * Enabled with `restricted.encrypt = true` and a 32-byte key in
 * `restricted.key` (base64). Sealed rows keep the ciphertext in
 * encrypted_payload and blank the plaintext columns. The key is required to
 * read them; losing it loses the values, so it must be backed up off-server.
 */
final class RestrictedVault
{
    private const FIELDS = ['numeric_value', 'source_name', 'source_url', 'quality_note'];
    private const CIPHER = 'aes-256-gcm';
    private const CONTEXT = 'bpdd-restricted-observation-v1';

    public function enabled(): bool
    {
        return filter_var(env('restricted.encrypt', false), FILTER_VALIDATE_BOOLEAN) && $this->key() !== null;
    }

    public function sealValue(string $plain): string
    {
        $key = $this->key();
        if ($key === null) {
            throw new \RuntimeException('The restricted-data key is missing or is not 32 bytes of base64.');
        }

        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag, self::CONTEXT);
        if ($cipher === false) {
            throw new \RuntimeException('The value could not be encrypted.');
        }

        return base64_encode(json_encode([
            'v' => 1,
            'k' => (string) env('restricted.keyId', 'k1'),
            'n' => base64_encode($nonce),
            't' => base64_encode($tag),
            'c' => base64_encode($cipher),
        ], JSON_UNESCAPED_SLASHES));
    }

    public function openValue(string $payload): ?string
    {
        $key = $this->key();
        $data = json_decode(base64_decode($payload, true) ?: '', true);
        if ($key === null || ! is_array($data) || ! isset($data['n'], $data['t'], $data['c'])) {
            return null;
        }

        $plain = openssl_decrypt(
            base64_decode((string) $data['c'], true) ?: '',
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            base64_decode((string) $data['n'], true) ?: '',
            base64_decode((string) $data['t'], true) ?: '',
            self::CONTEXT
        );

        return $plain === false ? null : $plain;
    }

    /** Seal restricted values into encrypted_payload; other rows pass through. */
    public function sealObservation(array $row): array
    {
        if (! $this->enabled() || ($row['classification'] ?? '') !== 'restricted') {
            return $row;
        }

        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = $row[$field] ?? null;
        }

        $row['encrypted_payload'] = $this->sealValue(json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $row['is_encrypted'] = 1;
        $row['numeric_value'] = null;
        $row['source_name'] = '';
        $row['source_url'] = null;
        $row['quality_note'] = null;

        return $row;
    }

    /** Decrypt a sealed row for an authorized reader. */
    public function revealRow(array $row): array
    {
        if (empty($row['is_encrypted']) || empty($row['encrypted_payload'])) {
            return $row;
        }

        $plain = $this->openValue((string) $row['encrypted_payload']);
        if ($plain === null) {
            $row['vault_error'] = 'The restricted value could not be decrypted; check restricted.key.';

            return $row;
        }

        $values = json_decode($plain, true);
        if (! is_array($values)) {
            $row['vault_error'] = 'The restricted payload is not readable.';

            return $row;
        }
        foreach (self::FIELDS as $field) {
            $row[$field] = $values[$field] ?? null;
        }

        return $row;
    }

    public function sealSnapshot(array $snapshot, string $classification): string
    {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE);
        if ($this->enabled() && $classification === 'restricted') {
            return json_encode(['vault' => $this->sealValue($json)], JSON_UNESCAPED_SLASHES);
        }

        return $json;
    }

    public function revealSnapshotJson(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data)) {
            return [];
        }
        if (isset($data['vault'])) {
            $plain = $this->openValue((string) $data['vault']);

            return $plain === null ? [] : (json_decode($plain, true) ?: []);
        }

        return $data;
    }

    private function key(): ?string
    {
        $raw = (string) env('restricted.key', '');
        if ($raw === '') {
            return null;
        }
        $decoded = base64_decode($raw, true);

        return is_string($decoded) && strlen($decoded) === 32 ? $decoded : null;
    }
}
