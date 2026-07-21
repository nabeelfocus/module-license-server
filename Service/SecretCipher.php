<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Encrypts per-license HMAC secrets at rest with the store's crypt key.
 *
 * Values are stored in the standard Magento envelope format ("keyN:cipherN:payload"),
 * detected by pattern so plain legacy values keep working and get re-encrypted on
 * the next save.
 */
class SecretCipher
{
    /** Magento encryptor envelope: "<key_version>:<cipher_version>:<base64>" */
    private const ENVELOPE_PATTERN = '/^\d+:\d+:.+$/';

    /**
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly EncryptorInterface $encryptor
    ) {}

    /**
     * Encrypt a secret unless it is already in encrypted envelope format.
     */
    public function encryptIfPlain(?string $secret): ?string
    {
        if ($secret === null || $secret === '') {
            return $secret;
        }
        if (preg_match(self::ENVELOPE_PATTERN, $secret)) {
            return $secret;
        }
        return $this->encryptor->encrypt($secret);
    }

    /**
     * Decrypt a stored secret; passes plain legacy values through unchanged.
     */
    public function decrypt(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }
        if (!preg_match(self::ENVELOPE_PATTERN, $stored)) {
            return $stored;
        }
        return (string) $this->encryptor->decrypt($stored);
    }
}
