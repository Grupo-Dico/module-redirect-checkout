<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\App\ResourceConnection;

/**
 * Lectura de la tabla `sepomex` (propiedad de LeanCommerce_Sepomex). No escribe.
 */
class SepomexLookup
{
    /** @var ResourceConnection */
    private $resource;

    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @return array{id_estado:string,estado:string,municipio:string,ciudad:string,store_url:string,exclusion_url:string,colonies:string[]}|null
     */
    public function find(string $zip): ?array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName('sepomex'),
                ['id_estado', 'estado', 'municipio', 'ciudad', 'store_url', 'exclusion_url', 'asentamiento']
            )
            ->where('cp = ?', $zip);
        $rows = $connection->fetchAll($select);
        if (!$rows) {
            return null;
        }
        $first = $rows[0];
        $colonies = array_values(array_unique(array_filter(array_map('strval', array_column($rows, 'asentamiento')))));

        return [
            'id_estado' => (string)$first['id_estado'],
            'estado' => (string)$first['estado'],
            'municipio' => (string)$first['municipio'],
            'ciudad' => (string)$first['ciudad'],
            'store_url' => trim((string)$first['store_url']),
            'exclusion_url' => trim((string)$first['exclusion_url']),
            'colonies' => $colonies,
        ];
    }
}
