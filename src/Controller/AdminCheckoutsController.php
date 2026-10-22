<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AdminCheckoutReviewService;
use App\Service\PageContext;
use App\Service\StripeCheckoutService;
use Cake\Http\Response;
use Throwable;

class AdminCheckoutsController extends AdminAreaController
{
    /** Read-only queue: expose only operational fields and mapped explanations. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $query = $this->fetchTable('CheckoutSessions')->find()
            ->select(['id', 'customer_id', 'status', 'failure_code', 'total_amount', 'currency', 'created'])
            ->where(['status IN' => ['creating', 'open', 'processing', 'review']])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC']);
        $checkouts = $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]);
        $reasons = [
            'provider_unavailable' => 'Payment provider unavailable',
            'creation_uncertain' => 'Checkout creation needs verification',
            'payment_mismatch' => 'Payment details need verification',
            'fulfillment_failed' => 'Order fulfillment needs review',
            'legacy_pending' => 'Legacy checkout needs review',
            'reservation_mismatch' => 'Stock reservation needs review',
        ];
        $this->set(compact('checkouts', 'reasons'));
    }

    /** Show operational details without provider identifiers, payloads or customer contact data. */
    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);
        $checkout = $this->fetchTable('CheckoutSessions')->find()
            ->select(['id', 'customer_id', 'status', 'reservation_status', 'total_amount', 'currency',
                'failure_code', 'created', 'completed_at', 'stripe_checkout_session_id'])
            ->where(['id' => $id])->firstOrFail();
        $canCheck = (bool)$checkout->stripe_checkout_session_id
            && !in_array($checkout->status, ['fulfilled', 'expired', 'failed'], true);
        $canCancel = $canCheck && $checkout->status !== 'processing';
        $this->set(compact('checkout', 'canCheck', 'canCancel'));
    }

    /** Recheck a server-stored session via a protected POST, never trust browser payment fields. */
    public function check(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $this->fetchTable('CheckoutSessions')->find()->select(['id'])->where(['id' => $id])->firstOrFail();
        try {
            $service = new AdminCheckoutReviewService($this->getTableLocator(), new StripeCheckoutService());
            $status = $service->check($id);
            $message = match ($status) {
                'fulfilled' => 'Payment confirmed and order recorded.',
                'expired' => 'Stripe confirmed expiry. The stock reservation has been released.',
                'failed' => 'This checkout is already closed.',
                default => 'Payment is not yet confirmed. The checkout remains open for review.',
            };
            $this->Flash->success($message);
        } catch (Throwable) {
            $this->Flash->error('Unable to verify this payment. No manual payment approval was applied. '
                . 'Check the payment provider and try again later.');
        }

        return $this->redirect('/admin/checkouts/' . $id . PageContext::suffix($this->request->getQueryParams()));
    }

    /** Cancel only a verified unpaid provider session through an active administrator's protected POST. */
    public function cancel(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $this->fetchTable('CheckoutSessions')->find()->select(['id'])->where(['id' => $id])->firstOrFail();
        try {
            $status = (new AdminCheckoutReviewService($this->getTableLocator(), new StripeCheckoutService()))
                ->cancel($id);
            if ($status === 'processing') {
                $this->Flash->error('Payment is processing. It was not cancelled and its stock reservation was kept. '
                    . 'Check payment status again later.');
            } else {
                $this->Flash->success(match ($status) {
                    'fulfilled' => 'Payment was already confirmed. The order is recorded; no payment was cancelled.',
                    'expired' => 'The unpaid checkout is closed. Its stock reservation has been released.',
                    'failed' => 'This checkout is already closed. Its saved record is retained.',
                    default => 'Cancellation could not be confirmed. Check payment status before retrying.',
                });
            }
        } catch (Throwable) {
            $this->Flash->error('Cancellation could not be confirmed. No forced cancellation or manual stock release '
                . 'was applied. Check payment status or the Stripe Test dashboard before retrying.');
        }

        return $this->redirect('/admin/checkouts/' . $id . PageContext::suffix($this->request->getQueryParams()));
    }
}
