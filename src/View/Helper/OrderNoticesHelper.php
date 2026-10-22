<?php
declare(strict_types=1);

namespace App\View\Helper;

use Cake\Datasource\FactoryLocator;
use Cake\View\Helper;

/** Persistent order state provides recent in-system notices without emailing customer data. */
class OrderNoticesHelper extends Helper
{
    /** Show recent shipping/delivery notices only to the active owner represented by this session. */
    public function recent(): array
    {
        $request = $this->getView()->getRequest();
        $session = $request->getSession();
        $identity = $request->getAttribute('identity');
        $id = (int)$session->read('Auth.customer_id');
        if (
            $session->read('Auth.role') !== 'customer' || !$identity || $id < 1
            || (int)$session->read('Auth.id') !== $id || (int)$identity->getIdentifier() !== $id
        ) {
            return [];
        }

        return FactoryLocator::get('Table')->get('Orders')->find()
            ->select(['Orders.id', 'Orders.fulfilment_status', 'Orders.carrier', 'Orders.tracking_number',
                'Orders.tracking_updated_at'])
            ->innerJoinWith('Customers', static fn($query) => $query->where(['Customers.active' => true]))
            ->where(['Orders.customer_id' => $id, 'Orders.payment_status' => 'paid',
                'Orders.fulfilment_status IN' => ['shipped', 'delivered']])
            ->orderBy(['Orders.tracking_updated_at' => 'DESC', 'Orders.id' => 'DESC'])
            ->limit(3)->all()->toList();
    }
}
