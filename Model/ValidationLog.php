<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * ValidationLog entity model — rows are created via ValidationLogFactory::create() and saved via Model::save().
 */
class ValidationLog extends AbstractModel
{
    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(\Focus\LicenseServer\Model\ResourceModel\ValidationLog::class);
    }

    /**
     * @return ?int
     */
    public function getLogId(): ?int
    {
        $id = $this->getData('log_id');
        return $id !== null ? (int) $id : null;
    }

    /**
     * @return string
     */
    public function getLicenseKeyPrefix(): string
    {
        return (string) $this->getData('license_key_prefix');
    }

    /**
     * @return ?int
     */
    public function getLicenseId(): ?int
    {
        $v = $this->getData('license_id');
        return $v !== null ? (int) $v : null;
    }

    /**
     * @return string
     */
    public function getModuleName(): string
    {
        return (string) $this->getData('module_name');
    }

    /**
     * @return string
     */
    public function getDomainNormalized(): string
    {
        return (string) $this->getData('domain_normalized');
    }

    /**
     * @return string
     */
    public function getAction(): string
    {
        return (string) $this->getData('action');
    }

    /**
     * @return string
     */
    public function getResultCode(): string
    {
        return (string) $this->getData('result_code');
    }

    /**
     * @return ?string
     */
    public function getIp(): ?string
    {
        $v = $this->getData('ip');
        return $v !== null ? (string) $v : null;
    }

    /**
     * @return ?string
     */
    public function getCreatedAt(): ?string
    {
        $v = $this->getData('created_at');
        return $v !== null ? (string) $v : null;
    }
}
