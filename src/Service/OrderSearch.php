<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\BadRequestException;
use Cake\ORM\Query\SelectQuery;

class OrderSearch
{
    /** Apply bounded filters to an already authorized query, retaining its ownership condition. */
    public static function apply(SelectQuery $query, array $params, bool $admin = false): array
    {
        $q = $params['q'] ?? '';
        $status = $params['status'] ?? '';
        if (
            !is_string($q) || mb_strlen($q) > 100 || !is_string($status)
            || ($status !== '' && !array_key_exists($status, OrderTrackingService::LABELS))
        ) {
            throw new BadRequestException('Invalid order search.');
        }
        $q = trim($q);
        if ($status !== '') {
            $query->where(['Orders.fulfilment_status' => $status]);
        }
        if ($q !== '') {
            $conditions = ['Orders.tracking_number LIKE' => '%' . $q . '%'];
            if (ctype_digit(ltrim($q, '#')) && strlen(ltrim($q, '#')) <= 9) {
                $conditions['Orders.id'] = (int)ltrim($q, '#');
            }
            if ($admin) {
                $conditions += ['Customers.email LIKE' => '%' . $q . '%',
                    'Orders.shipping_first_name LIKE' => '%' . $q . '%',
                    'Orders.shipping_last_name LIKE' => '%' . $q . '%'];
            }
            $query->where(['OR' => $conditions]);
        }

        return compact('q', 'status');
    }
}
