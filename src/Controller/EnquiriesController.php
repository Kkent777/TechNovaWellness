<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Enquiry;
use App\Service\PageContext;
use App\Service\RecaptchaService;
use App\Service\SecurityAudit;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\ORM\Exception\PersistenceFailedException;
use PDOException;

class EnquiriesController extends AdminAreaController
{
    protected array $publicActions = ['add'];

    /** Display and process the public enquiry form. */
    public function add(): ?Response
    {
        $enquiry = $this->Enquiries->newEmptyEntity();
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            $data = [];
            foreach (['full_name', 'email', 'subject', 'message', 'g-recaptcha-response'] as $field) {
                $value = $this->request->getData($field);
                $data[$field] = is_string($value) ? $value : '';
                $this->setRequest($this->request->withData($field, $data[$field]));
            }
            $enquiry = $this->Enquiries->patchEntity($enquiry, $data);
            $saveFailed = false;
            if (!$recaptcha->verify($data['g-recaptcha-response'])) {
                $enquiry->setError('recaptcha', ['invalid' => 'Please complete the security check.']);
            }
            if (!$enquiry->getErrors()) {
                $enquiry->set('status', 'new');
                $enquiry->set('submitted_at', new DateTime());
                try {
                    if ($this->Enquiries->save($enquiry)) {
                        $this->Flash->success('Your enquiry has been submitted successfully.');

                        return $this->redirect('/contact');
                    }
                    $saveFailed = !$enquiry->hasErrors();
                } catch (PDOException | PersistenceFailedException) {
                    $saveFailed = true;
                }
            }
            $this->Flash->error($saveFailed
                ? 'Your enquiry could not be submitted right now. Please try again later.'
                : 'Please correct the highlighted fields.');
        }
        $this->set(compact('enquiry'));

        return null;
    }

    /** List enquiries for authenticated administrators. */
    public function index(): ?Response
    {
        $search = trim((string)$this->request->getQuery('q'));
        $status = (string)$this->request->getQuery('status');
        $query = $this->Enquiries->find('adminList', search: $search, status: $status);
        $enquiries = $this->paginate($query, ['limit' => 20]);
        $counts = [
            'total' => $this->Enquiries->find()->count(),
            'new' => $this->Enquiries->find()->where(['status' => 'new'])->count(),
            'processed' => $this->Enquiries->find()->where(['status' => 'processed'])->count(),
        ];
        $this->set(compact('enquiries', 'counts', 'search', 'status'));

        return null;
    }

    /** Display one enquiry to an authenticated administrator. */
    public function view(int $id): ?Response
    {
        $enquiry = $this->fetchEnquiry($id);
        $this->set(compact('enquiry'));

        return null;
    }

    /** Mark an enquiry as processed. */
    public function process(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $enquiry = $this->fetchEnquiry($id);
        if ($enquiry->status === 'processed') {
            $this->Flash->info('This enquiry is already processed.');

            return $this->redirect('/admin/enquiries/' . $id . PageContext::suffix($this->request->getQueryParams()));
        }
        if ($this->Enquiries->markProcessed($enquiry, $this->currentAdminId)) {
            SecurityAudit::record('enquiry_processed', $this->request, ['resource_id' => $id]);
            $this->Flash->success('Enquiry marked as processed.');
        } else {
            $this->Flash->error('The enquiry could not be updated.');
        }

        return $this->redirect('/admin/enquiries/' . $id . PageContext::suffix($this->request->getQueryParams()));
    }

    /** Delete an enquiry after a protected confirmation form. */
    public function delete(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $enquiry = $this->fetchEnquiry($id);
        if ($this->Enquiries->delete($enquiry)) {
            SecurityAudit::record('enquiry_deleted', $this->request, ['resource_id' => $id]);
            $this->Flash->success('Enquiry deleted.');
        } else {
            $this->Flash->error('The enquiry could not be deleted.');
        }

        return $this->redirect('/admin/enquiries' . PageContext::suffix($this->request->getQueryParams()));
    }

    /** Fetch an enquiry or return a generic not-found response. */
    private function fetchEnquiry(int $id): Enquiry
    {
        $enquiry = $this->Enquiries->find()->where(['Enquiries.id' => $id])->first();
        if (!$enquiry) {
            throw new NotFoundException('Enquiry not found.');
        }

        return $enquiry;
    }
}
