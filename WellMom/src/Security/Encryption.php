<?php

declare(strict_types=1);

namespace WellMom\Security;

/**
 * AES-256-GCM authenticated encryption for sensitive medical data.
 *
 * Encrypted format (base64-encoded):
 *   [12-byte nonce][16-byte GCM auth tag][ciphertext]
 *
 * The encryption key is loaded from the APP_KEY environment variable, which
 * must be at least 64 hex characters (representing 32 raw bytes).
 * Generate one with: php -r "echo bin2hex(random_bytes(32));"
 */
class Encryption
{
    private const CIPHER    = 'aes-256-gcm';
    private const NONCE_LEN = 12;
    private const TAG_LEN   = 16;

    /**
     * @throws \RuntimeException if APP_KEY is missing or too short.
     */
    private static function key(): string
    {
        $hex = $_ENV['APP_KEY'] ?? '';
        if (strlen($hex) < 64) {
            throw new \RuntimeException(
                'APP_KEY must be at least 64 hex characters. ' .
                'Generate one with: php -r "echo bin2hex(random_bytes(32));"'
            );
        }
        /** @var string */
        $raw = hex2bin(substr($hex, 0, 64));
        if ($raw === false) {
            throw new \RuntimeException('APP_KEY contains non-hex characters.');
        }
        return $raw;
    }

    /**
     * Encrypts $plaintext and returns a base64-encoded string suitable for
     * storage in a database TEXT or VARCHAR column.
     *
     * @throws \RuntimeException on OpenSSL failure.
     */
    public static function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(self::NONCE_LEN);
        $tag   = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            self::TAG_LEN
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed: ' . openssl_error_string());
        }

        return base64_encode($nonce . $tag . $ciphertext);
    }

    /**
     * Decrypts a value previously produced by encrypt().
     *
     * @throws \RuntimeException if the ciphertext is malformed or tampered.
     */
    public static function decrypt(string $encoded): string
    {
        $data = base64_decode($encoded, true);
        $minLen = self::NONCE_LEN + self::TAG_LEN + 1;

        if ($data === false || strlen($data) < $minLen) {
            throw new \RuntimeException('Encrypted data is malformed.');
        }

        $nonce      = substr($data, 0, self::NONCE_LEN);
        $tag        = substr($data, self::NONCE_LEN, self::TAG_LEN);
        $ciphertext = substr($data, self::NONCE_LEN + self::TAG_LEN);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        if ($plaintext === false) {
            throw new \RuntimeException(
                'Decryption failed — data may have been tampered with.'
            );
        }

        return $plaintext;
    }

    /**
     * Returns true when the given string looks like an encrypted value
     * (i.e. it was produced by encrypt() and not stored in plaintext).
     * Useful for migrating existing plaintext records gracefully.
     */
    public static function isEncrypted(string $value): bool
    {
        $data = base64_decode($value, true);
        return $data !== false && strlen($data) >= self::NONCE_LEN + self::TAG_LEN + 1;
    }
}
