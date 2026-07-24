<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;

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
        // appended last, and only when non-empty — see build()
        'protected_modules',
    ];

    /**
     * Canonical JSON over the signed fields. protected_modules is appended
     * only when non-empty (client mirrors the same condition), so old
     * payloads still verify while tampering still fails closed.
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

        $protectedModules = array_map('strval', array_values($result->getProtectedModules()));
        if ($protectedModules !== []) {
            $payload['protected_modules'] = $protectedModules;
        }

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
