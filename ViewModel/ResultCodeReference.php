<?php
declare(strict_types=1);

namespace Focus\LicenseServer\ViewModel;

use Focus\LicenseServer\Model\ResultCodeRegistry;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Exposes the full result-code registry to the "Result Code Reference"
 * panel on the validation log grid page.
 */
class ResultCodeReference implements ArgumentInterface
{
    public function __construct(
        private readonly ResultCodeRegistry $registry
    ) {}

    /**
     * @return array<string, array{label: string, description: string, severity: string}>
     */
    public function getAll(): array
    {
        return $this->registry->getAll();
    }
}
