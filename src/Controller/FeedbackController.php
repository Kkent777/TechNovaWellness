<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class FeedbackController extends CustomerAreaController
{
    /** List only the signed-in customer's submissions. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $feedback = $this->paginate(
            $this->fetchTable('CustomerFeedback')->find()
            ->select(['id', 'category', 'subject', 'status', 'created'])
            ->where(['customer_id' => $this->currentCustomerId])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC']),
            ['limit' => 20, 'maxLimit' => 20],
        );
        $this->set(compact('feedback'));
    }

    /** Accept a new idea or issue from the signed-in customer. */
    public function add(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $table = $this->fetchTable('CustomerFeedback');
        $feedback = $table->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = [];
            foreach (['category', 'subject', 'body'] as $field) {
                $value = $this->request->getData($field);
                $data[$field] = is_string($value) ? $value : '';
            }
            $feedback = $table->patchEntity($feedback, $data);
            if (!$feedback->hasErrors()) {
                $feedback->set('customer_id', $this->currentCustomerId);
                $feedback->set('status', 'pending');
                if ($table->save($feedback)) {
                    $this->Flash->success('Your feedback has been submitted.');

                    return $this->redirect('/feedback');
                }
            }
            $this->Flash->error('Please correct the highlighted fields.');
        }
        $this->set(compact('feedback'));

        return null;
    }

    /** Hide unowned feedback behind the same not-found response as missing ids. */
    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);
        $feedback = $this->fetchTable('CustomerFeedback')->find()
            ->select(['id', 'category', 'subject', 'body', 'status', 'created', 'modified'])
            ->where(['id' => $id, 'customer_id' => $this->currentCustomerId])
            ->firstOrFail();
        $this->set(compact('feedback'));
    }
}
