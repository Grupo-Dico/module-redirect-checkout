<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;

/**
 * Cobertura del CP en `shipping_tablerate` del website. Solo lectura; no depende del carrito.
 */
class TablerateCoverage
{
    private const COUNTRY = 'MX';

    /** @var ResourceConnection */
    private $resource;

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ResourceConnection $resource, ScopeConfigInterface $scopeConfig)
    {
        $this->resource = $resource;
        $this->scopeConfig = $scopeConfig;
    }

    public function isCovered(string $zip, int $websiteId): bool
    {
        if (!$this->scopeConfig->isSetFlag('carriers/tablerate/active', ScopeInterface::SCOPE_WEBSITE, $websiteId)) {
            return false;
        }
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('shipping_tablerate'), ['pk'])
            ->where('website_id = ?', $websiteId)
            ->where('dest_country_id IN (?)', [self::COUNTRY, '0'])
            ->where(
                '(dest_zip = ?) OR (dest_zip IN (\'\', \'*\') AND dest_region_id = 0)',
                $zip
            )
            ->limit(1);

        return (bool)$connection->fetchOne($select);
    }
}
