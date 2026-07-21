<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Magento\Framework\App\Cache\Type\Config as ConfigCache;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Manages the Ed25519 key pair used to sign every API response.
 *
 * - Private key: stored encrypted (store crypt key) in core_config_data.
 * - Public key: plain in config; embedded verbatim into the client module's
 *   ServerKeyring so client stores can verify responses offline.
 * - key_id: versioned identifier sent with every response, enabling future
 *   key rotation (client bundles current + next public key).
 *
 * Generate via: bin/magento focus:license:generate-keys
 */
class KeyPairManager
{
    public const XML_PATH_KEY_ID = 'focus_license/security/signing_key_id';
    public const XML_PATH_PUBLIC_KEY = 'focus_license/security/signing_public_key';
    public const XML_PATH_PRIVATE_KEY = 'focus_license/security/signing_private_key';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param WriterInterface $configWriter
     * @param EncryptorInterface $encryptor
     * @param TypeListInterface $cacheTypeList
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly WriterInterface $configWriter,
        private readonly EncryptorInterface $encryptor,
        private readonly TypeListInterface $cacheTypeList
    ) {}

    /**
     * Generate and persist a new Ed25519 key pair.
     *
     * @param bool $force Overwrite an existing pair (invalidates all deployed clients!)
     * @return array{key_id: string, public_key: string}
     * @throws LocalizedException
     */
    public function generate(bool $force = false): array
    {
        if (!$force && $this->getKeyId() !== '') {
            throw new LocalizedException(__(
                'A signing key pair already exists (%1). Use --force to replace it — '
                . 'this invalidates every deployed client until they receive the new public key.',
                $this->getKeyId()
            ));
        }

        $keyPair = sodium_crypto_sign_keypair();
        $keyId = 'focus-' . date('Y') . '-' . substr(bin2hex(random_bytes(4)), 0, 6);

        $this->configWriter->save(self::XML_PATH_KEY_ID, $keyId);
        $this->configWriter->save(
            self::XML_PATH_PUBLIC_KEY,
            base64_encode(sodium_crypto_sign_publickey($keyPair))
        );
        $this->configWriter->save(
            self::XML_PATH_PRIVATE_KEY,
            $this->encryptor->encrypt(base64_encode(sodium_crypto_sign_secretkey($keyPair)))
        );

        $this->cacheTypeList->cleanType(ConfigCache::TYPE_IDENTIFIER);

        return [
            'key_id' => $keyId,
            'public_key' => base64_encode(sodium_crypto_sign_publickey($keyPair)),
        ];
    }

    /**
     * Import an EXISTING signing identity (key_id + key pair) into this
     * instance. This is how the one production signing identity is moved to
     * the machine that will actually issue licenses — never by copying the
     * encrypted DB value, because the private key is encrypted with each
     * store's own crypt key and would not decrypt elsewhere.
     *
     * The pair is verified with a sign/verify round-trip before it is stored,
     * so a truncated or mismatched key can never be silently installed.
     *
     * @param string $keyId
     * @param string $publicKeyBase64
     * @param string $privateKeyBase64
     * @param bool   $force Overwrite an existing identity on this instance
     * @throws LocalizedException
     */
    public function import(
        string $keyId,
        string $publicKeyBase64,
        string $privateKeyBase64,
        bool $force = false
    ): void {
        $keyId = trim($keyId);
        if ($keyId === '') {
            throw new LocalizedException(__('A key id is required.'));
        }

        if (!$force && $this->getKeyId() !== '' && $this->getKeyId() !== $keyId) {
            throw new LocalizedException(__(
                'This instance already holds signing identity "%1". Use --force to replace it — '
                . 'every deployed client that only knows the old public key will stop validating.',
                $this->getKeyId()
            ));
        }

        $publicKey  = base64_decode(trim($publicKeyBase64), true);
        $privateKey = base64_decode(trim($privateKeyBase64), true);

        if ($publicKey === false || $privateKey === false) {
            throw new LocalizedException(__('Public and private keys must be valid base64.'));
        }
        if (strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new LocalizedException(__('Public key must be %1 bytes.', SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES));
        }
        if (strlen($privateKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new LocalizedException(__('Private key must be %1 bytes.', SODIUM_CRYPTO_SIGN_SECRETKEYBYTES));
        }

        // Prove the two halves belong together before trusting them.
        try {
            $probe = 'focus-licensing-key-import-probe';
            $signature = sodium_crypto_sign_detached($probe, $privateKey);
            if (!sodium_crypto_sign_verify_detached($signature, $probe, $publicKey)) {
                throw new LocalizedException(__('The private key does not match the public key.'));
            }
        } catch (\SodiumException $e) {
            throw new LocalizedException(__('Key pair could not be verified: %1', $e->getMessage()));
        }

        $this->configWriter->save(self::XML_PATH_KEY_ID, $keyId);
        $this->configWriter->save(self::XML_PATH_PUBLIC_KEY, base64_encode($publicKey));
        // Re-encrypted with THIS store's crypt key — that is why a raw DB copy fails.
        $this->configWriter->save(
            self::XML_PATH_PRIVATE_KEY,
            $this->encryptor->encrypt(base64_encode($privateKey))
        );

        $this->cacheTypeList->cleanType(ConfigCache::TYPE_IDENTIFIER);
    }

    /**
     * @return string
     */
    public function getKeyId(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_KEY_ID);
    }

    /**
     * @return string
     */
    public function getPublicKey(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_PUBLIC_KEY);
    }

    /**
     * Raw (binary) Ed25519 secret key, or null when no pair is configured.
     */
    public function getPrivateKey(): ?string
    {
        $encrypted = (string) $this->scopeConfig->getValue(self::XML_PATH_PRIVATE_KEY);
        if ($encrypted === '') {
            return null;
        }
        $base64 = $this->encryptor->decrypt($encrypted);
        $binary = base64_decode($base64, true);

        return $binary === false ? null : $binary;
    }
}
