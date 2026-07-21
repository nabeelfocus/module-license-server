<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;

/**
 * Builds the canonical byte string that gets signed / verified.
 *
 * CONTRACT: the field list and canonicalization below are mirrored in the
 * client module (Focus\Licensing\Service\SignatureVerifier). Any change here
 * is a breaking wire change — bump the key_id and ship a new client.
 *
 * Deliberately excluded from the signature:
 *   - message   (server may reword human text freely)
 *   - secret    (transported once over TLS, never part of signed state)
 *   - signature / key_id / request_id (metadata about the signature itself)
 */
class SignaturePayload
{
    public const SIGNED_FIELDS = [
        'success',
        'code',
        'status',
        'allowed_modules',
        'license_revision',
        'domain',
        'expires_at',
        'check_again_in',
        'issued_at',
    ];

    /**
     * Canonical JSON over the signed fields (fixed order, fixed encoding).
     *
     * allowed_modules MUST be signed: it is the value the client acts on.
     * An unsigned module list could be edited in the client's cached state
     * without breaking the signature.
     */
    public function build(ValidationResultInterface $result): string
    {
        $payload = [
            'success' => $result->getSuccess(),
            'code' => $result->getCode(),
            'status' => $result->getStatus(),
            'allowed_modules' => array_map('strval', array_values($result->getAllowedModules())),
            'license_revision' => $result->getLicenseRevision(),
            'domain' => $result->getDomain(),
            'expires_at' => $result->getExpiresAt(),
            'check_again_in' => $result->getCheckAgainIn(),
            'issued_at' => $result->getIssuedAt(),
        ];

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
