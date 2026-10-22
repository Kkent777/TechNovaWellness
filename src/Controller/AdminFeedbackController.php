<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\CustomerFeedbackTable;
use App\Service\PageContext;
use Cake\Http\Response;

class AdminFeedbackController extends AdminAreaController
{
    /** Show a bounded, filterable review queue. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $status = $this->request->getQuery('status');
        $status = is_string($status) && isset(CustomerFeedbackTable::STATUSES[$status]) ? $status : '';
        $query = $this->fetchTable('CustomerFeedback')->find()
            ->select(['id', 'customer_id', 'category', 'subject', 'status', 'created'])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC']);
        if ($status !== '') {
            $query->where(['status' => $status]);
        }
        $feedback = $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]);
        $this->set(compact('feedback', 'status'));
    }

    /** Show one submission and its private administrator note. */
    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);
        $feedback = $this->fetchTable('CustomerFeedback')->find()
            ->where(['CustomerFeedback.id' => $id])
            ->contain(['Customers' => function ($query) {
                return $query->select(['id', 'email', 'first_name', 'last_name']);
            }])->firstOrFail();
        $this->set(compact('feedback'));
    }

    /** Save a status and private note only from a current form version. */
    public function process(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('CustomerFeedback');
        $table->find()->select(['id'])->where(['id' => $id])->firstOrFail();
        $status = $this->request->getData('status');
        $note = $this->request->getData('handling_note');
        $version = $this->request->getData('version');
        if (
            !is_string($status) || !is_string($note)
            || !(is_string($version) || is_int($version))
            || preg_match('/\A[0-9]{1,9}\z/D', (string)$version) !== 1
            || !isset(CustomerFeedbackTable::STATUSES[$status])
            || mb_strlen($note) > 2000
        ) {
            $this->Flash->error('Choose a valid status and keep the private note within 2,000 characters.');

            return $this->redirect('/admin/feedback/' . $id . PageContext::suffix($this->request->getQueryParams()));
        }
        if ($table->updateHandling($id, $this->currentAdminId, $status, trim($note), (int)$version)) {
            $this->Flash->success('Feedback handling updated.');
        } else {
            $this->Flash->error('The feedback changed or could not be updated. Reload it and try again.');
        }

        return $this->redirect('/admin/feedback/' . $id . PageContext::suffix($this->request->getQueryParams()));
    }
}
