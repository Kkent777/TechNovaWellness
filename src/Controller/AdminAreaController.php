<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\SecurityAudit;
use Cake\Event\EventInterface;

/** Shared guard for the new admin management screens. */
abstract class AdminAreaController extends AppController
{
    protected int $currentAdminId;

    protected array $publicActions = [];

    /** Verify both the session role and the current, active database identity. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated([$this->request->getParam('action')]);
        if (in_array($this->request->getParam('action'), $this->publicActions, true)) {
            return;
        }
        $session = $this->request->getSession();
        $identity = $this->request->getAttribute('identity');
        $id = (int)$session->read('Auth.id');
        $valid = $identity && $id > 0 && $session->read('Auth.role') === 'admin'
            && (int)$session->read('Auth.id') === $id && (int)$identity->getIdentifier() === $id
            && $this->fetchTable('Admins')->exists(['id' => $id, 'active' => true]);
        if (!$valid) {
            $target = rawurlencode($this->request->getRequestTarget());
            $event->setResult($this->redirect('/admin/login?redirect=' . $target));
            $event->stopPropagation();

            return;
        }
        $this->currentAdminId = $id;
    }

    /** Record the response to an authorized administrator mutation without request payloads. */
    public function afterFilter(EventInterface $event): void
    {
        parent::afterFilter($event);
        if (isset($this->currentAdminId) && !$this->request->is('get') && !$this->request->is('head')) {
            SecurityAudit::record('admin_action_response', $this->request, [
                'admin_id' => $this->currentAdminId,
                'controller' => $this->getName(),
                'action' => (string)$this->request->getParam('action'),
                'resource_id' => (int)($this->request->getParam('pass')[0] ?? 0),
                'status' => $this->getResponse()->getStatusCode(),
            ]);
        }
    }
}
