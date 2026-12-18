<?php

namespace App\Services;

use RuntimeException;

class AesGcmEncryption
{
    private const PREFIX = 'gcm:v1:';

    public function __construct(private readonly ?string $appKey = null) {}

    public function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->encryptionKey(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Le chiffrement AES-256-GCM a échoué.');
        }

        return self::PREFIX.$this->base64UrlEncode($nonce).':'.$this->base64UrlEncode($tag).':'.$this->base64UrlEncode($ciphertext);
    }

    public function decrypt(string $value): string
    {
        if (! str_starts_with($value, self::PREFIX)) {
            return $value;
        }

        $parts = explode(':', substr($value, strlen(self::PREFIX)));
        if (count($parts) !== 3) {
            throw new RuntimeException('Format de donnée chiffrée invalide.');
        }

        [$nonceValue, $tagValue, $ciphertextValue] = $parts;
        $nonce = $this->base64UrlDecode($nonceValue);
        $tag = $this->base64UrlDecode($tagValue);
        $ciphertext = $this->base64UrlDecode($ciphertextValue);

        if (strlen($nonce) !== 12 || strlen($tag) !== 16) {
            throw new RuntimeException('Nonce ou tag d’intégrité invalide.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->encryptionKey(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
        );

        if ($plaintext === false) {
            throw new RuntimeException('Altération détectée : le tag GCM est invalide.');
        }

        return $plaintext;
    }

    public function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }

    private function encryptionKey(): string
    {
        $configuredKey = $this->appKey ?? (string) config('app.key');

        if (str_starts_with($configuredKey, 'base64:')) {
            $decodedKey = base64_decode(substr($configuredKey, 7), true);

            if ($decodedKey !== false && strlen($decodedKey) === 32) {
                return $decodedKey;
            }
        }

        return hash('sha256', 'agri-saas:aes-gcm:v1|'.$configuredKey, true);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new RuntimeException('Encodage Base64URL invalide.');
        }

        return $decoded;
    }
}
