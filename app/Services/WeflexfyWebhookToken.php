<?php

namespace App\Services;

use RuntimeException;

class WeflexfyWebhookToken
{
    public function decodeAndVerify(string $token): array
    {
        $secret = trim((string) config('services.weflexfy.secret_key'));
        if ($secret === '') {
            throw new RuntimeException('The webhook secret is not configured.');
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed webhook token.');
        }

        $header = $this->decodeJsonPart($parts[0]);
        $payload = $this->decodeJsonPart($parts[1]);
        $algorithms = [
            'HS256' => 'sha256',
            'HS384' => 'sha384',
            'HS512' => 'sha512',
        ];
        $algorithm = $algorithms[$header['alg'] ?? ''] ?? null;
        if ($algorithm === null) {
            throw new RuntimeException('Unexpected webhook signing algorithm.');
        }
        $signature = $this->decodeBase64Url($parts[2]);
        $expected = hash_hmac($algorithm, $parts[0] . '.' . $parts[1], $secret, true);
        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid webhook signature.');
        }

        if (isset($payload['exp']) && (!is_numeric($payload['exp']) || (int) $payload['exp'] < time())) {
            throw new RuntimeException('Webhook token has expired.');
        }

        if (isset($payload['nbf']) && (!is_numeric($payload['nbf']) || (int) $payload['nbf'] > time())) {
            throw new RuntimeException('Webhook token is not yet valid.');
        }

        return $payload;
    }

    private function decodeJsonPart(string $part): array
    {
        $decoded = json_decode($this->decodeBase64Url($part), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Malformed webhook token JSON.');
        }

        return $decoded;
    }

    private function decodeBase64Url(string $value): string
    {
        if ($value === '' || !preg_match('/^[A-Za-z0-9_-]+={0,2}$/', $value)) {
            throw new RuntimeException('Malformed webhook token encoding.');
        }

        $unpadded = rtrim($value, '=');
        $decoded = base64_decode(strtr($unpadded, '-_', '+/') . str_repeat('=', (4 - strlen($unpadded) % 4) % 4), true);
        if ($decoded === false) {
            throw new RuntimeException('Malformed webhook token encoding.');
        }

        return $decoded;
    }
}
