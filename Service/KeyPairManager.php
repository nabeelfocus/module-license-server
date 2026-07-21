<?php
declare(strict_types=1);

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

    public function getKeyId(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_KEY_ID);
    }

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
