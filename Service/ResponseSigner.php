<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;
use Focus\LicenseServer\Logger\Logger;

/**
 * Signs every ValidationResult with the server's Ed25519 private key.
 *
 * The client verifies the signature against the public key bundled in
 * Focus_Licensing. This is what makes a "fake license server" (hosts-file /
 * DNS redirect returning {"success":true}) useless: the fake cannot produce
 * a valid signature, and the client refuses unsigned state.
 */
class ResponseSigner
{
    private ?string $privateKey = null;
    private bool $keyLoaded = false;

    /**
     * @param KeyPairManager $keyPairManager
     * @param SignaturePayload $signaturePayload
     * @param Logger $logger
     */
    public function __construct(
        private readonly KeyPairManager $keyPairManager,
        private readonly SignaturePayload $signaturePayload,
        private readonly Logger $logger
    ) {}

    /**
     * Populate signature + key_id on a result. Never throws — an unsigned
     * response is a server misconfiguration the client will reject, but the
     * API itself must keep answering.
     */
    public function sign(ValidationResultInterface $result): ValidationResultInterface
    {
        $privateKey = $this->loadPrivateKey();
        if ($privateKey === null) {
            $this->logger->warning(
                'Focus_LicenseServer: no signing key configured — responses are UNSIGNED. '
                . 'Run bin/magento focus:license:generate-keys'
            );
            $result->setSignature('');
            $result->setKeyId('');
            return $result;
        }

        $canonical = $this->signaturePayload->build($result);
        $signature = sodium_crypto_sign_detached($canonical, $privateKey);

        $result->setSignature(base64_encode($signature));
        $result->setKeyId($this->keyPairManager->getKeyId());

        return $result;
    }

    /**
     * @return ?string
     */
    private function loadPrivateKey(): ?string
    {
        if (!$this->keyLoaded) {
            $this->privateKey = $this->keyPairManager->getPrivateKey();
            $this->keyLoaded = true;
        }
        return $this->privateKey;
    }
}
