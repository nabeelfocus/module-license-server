<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * ValidationLog entity model — rows are created via ValidationLogFactory::create() and saved via Model::save().
 */
class ValidationLog extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(\Focus\LicenseServer\Model\ResourceModel\ValidationLog::class);
    }

    public function getLogId(): ?int
    {
        $id = $this->getData('log_id');
        return $id !== null ? (int) $id : null;
    }

    public function getLicenseKeyPrefix(): string
    {
        return (string) $this->getData('license_key_prefix');
    }

    public function getLicenseId(): ?int
    {
        $v = $this->getData('license_id');
        return $v !== null ? (int) $v : null;
    }

    public function getModuleName(): string
    {
        return (string) $this->getData('module_name');
    }

    public function getDomainNormalized(): string
    {
        return (string) $this->getData('domain_normalized');
    }

    public function getAction(): string
    {
        return (string) $this->getData('action');
    }

    public function getResultCode(): string
    {
        return (string) $this->getData('result_code');
    }

    public function getIp(): ?string
    {
        $v = $this->getData('ip');
        return $v !== null ? (string) $v : null;
    }

    public function getCreatedAt(): ?string
    {
        $v = $this->getData('created_at');
        return $v !== null ? (string) $v : null;
    }
}
