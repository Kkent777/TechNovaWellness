<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;

/** Shared guard for the new customer management screens. */
abstract class CustomerAreaController extends AppController
{
    protected int $currentCustomerId;

    /** Verify both the session role and the current, active database identity. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated([$this->request->getParam('action')]);
        $session = $this->request->getSession();
        $identity = $this->request->getAttribute('identity');
        $id = (int)$session->read('Auth.customer_id');
        $valid = $identity && $id > 0 && $session->read('Auth.role') === 'customer'
            && (int)$session->read('Auth.id') === $id && (int)$identity->getIdentifier() === $id
            && $this->fetchTable('Customers')->exists(['id' => $id, 'active' => true]);
        if (!$valid) {
            $event->setResult($this->redirect('/login?redirect=' . rawurlencode($this->request->getRequestTarget())));
            $event->stopPropagation();

            return;
        }
        $this->currentCustomerId = $id;
    }
}
