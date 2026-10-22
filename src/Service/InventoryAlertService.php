<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorInterface;
use Cake\ORM\Query\SelectQuery;

/** Read-only stock alerts based on units available for purchase. */
class InventoryAlertService
{
    public const LOW_STOCK_THRESHOLD = 5;

    /** Use the same product table as the inventory request. */
    public function __construct(private LocatorInterface $tables)
    {
    }

    /** Filter active alerts, while leaving all products visible in the default list. */
    public function products(string $filter): SelectQuery
    {
        $query = $this->tables->get('Products')->find();
        $available = '(Products.stock_quantity - Products.reserved_quantity)';
        if ($filter === 'low') {
            $query->where([
                'Products.status' => 'active',
                $available . ' >' => 0,
                $available . ' <=' => self::LOW_STOCK_THRESHOLD,
            ]);
        } elseif ($filter === 'out') {
            $query->where(['Products.status' => 'active', $available . ' <=' => 0]);
        }

        return $query;
    }

    /** Count the complete catalogue, independently of list pagination and filtering. */
    public function summary(): array
    {
        return ['low' => $this->products('low')->count(), 'out' => $this->products('out')->count()];
    }
}
