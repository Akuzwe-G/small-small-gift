<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use InvalidArgumentException;

class StoryTransfer
{
    public const MIN_PASSPHRASE_BYTES = 24;

    public const MAX_PASSPHRASE_BYTES = 1024;

    public function validatePassphrase(#[\SensitiveParameter] string $passphrase): void
    {
        if (strlen($passphrase) < self::MIN_PASSPHRASE_BYTES || strlen($passphrase) > self::MAX_PASSPHRASE_BYTES) {
            throw new InvalidArgumentException('Use a transfer passphrase of 24 to 1024 bytes.');
        }
    }

    public function encrypt(string $json, #[\SensitiveParameter] string $passphrase): string
    {
        $salt = random_bytes(16);

        return json_encode([
            'format' => 'gift-transfer-v1',
            'salt' => base64_encode($salt),
            'payload' => $this->encrypter($passphrase, $salt)->encryptString($json),
        ], JSON_THROW_ON_ERROR);
    }

    public function decrypt(string $package, #[\SensitiveParameter] string $passphrase): string
    {
        $data = json_decode($package, true, 8, JSON_THROW_ON_ERROR);
        $salt = base64_decode($data['salt'] ?? '', true);
        if (($data['format'] ?? null) !== 'gift-transfer-v1' || ! is_string($salt) || strlen($salt) !== 16 || ! is_string($data['payload'] ?? null)) {
            throw new InvalidArgumentException('Invalid transfer package.');
        }

        return $this->encrypter($passphrase, $salt)->decryptString($data['payload']);
    }

    private function encrypter(#[\SensitiveParameter] string $passphrase, string $salt): Encrypter
    {
        $this->validatePassphrase($passphrase);

        return new Encrypter(hash_pbkdf2('sha256', $passphrase, $salt, 600_000, 32, true), 'AES-256-CBC');
    }
}
