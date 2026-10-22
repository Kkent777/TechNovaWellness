<?php
declare(strict_types=1);

namespace App\Service;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use RuntimeException;
use Throwable;

/** Review existing Test Mode payments and safely close verified unpaid sessions. */
class AdminCheckoutReviewService
{
    /** Use the existing table locator and Test Mode provider client. */
    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly StripeCheckoutService $provider,
    ) {
    }

    /** Confirm only a response bound to this checkout through the existing fulfilment transaction. */
    public function check(int $id): string
    {
        $sessions = $this->tables->get('CheckoutSessions');
        $attempt = $sessions->get($id);
        if (in_array($attempt->status, ['fulfilled', 'expired', 'failed'], true)) {
            return (string)$attempt->status;
        }
        if (!$attempt->stripe_checkout_session_id) {
            throw new RuntimeException('No existing payment session is available for verification.');
        }
        $payment = $this->provider->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
        if (!PaymentConfirmationService::matches($attempt, $payment)) {
            throw new RuntimeException('Payment details require review.');
        }
        (new PaymentConfirmationService($this->tables))->confirm($payment);

        return (string)$sessions->get($id)->status;
    }

    /** Verify before expiry; payment confirmation and stock release stay in the existing transaction. */
    public function cancel(int $id): string
    {
        $sessions = $this->tables->get('CheckoutSessions');
        $attempt = $sessions->get($id);
        if (in_array($attempt->status, ['fulfilled', 'expired', 'failed'], true)) {
            return (string)$attempt->status;
        }
        if (!$attempt->stripe_checkout_session_id) {
            throw new RuntimeException('No verified payment session is available for cancellation.');
        }
        $payment = $this->provider->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
        if (!PaymentConfirmationService::matches($attempt, $payment)) {
            throw new RuntimeException('Payment details require review before cancellation.');
        }
        if (
            (($payment['status'] ?? '') === 'complete' && ($payment['payment_status'] ?? '') === 'paid')
            || (($payment['status'] ?? '') === 'expired' && ($payment['payment_status'] ?? '') === 'unpaid')
        ) {
            (new PaymentConfirmationService($this->tables))->confirm($payment);

            return (string)$sessions->get($id)->status;
        }
        $current = $sessions->get($id);
        if (in_array($current->status, ['fulfilled', 'expired', 'failed'], true)) {
            return (string)$current->status;
        }
        if ($current->status === 'processing' || ($payment['status'] ?? '') === 'complete') {
            return 'processing';
        }
        if (
            !PaymentConfirmationService::matches($current, $payment)
            || ($payment['status'] ?? '') !== 'open' || ($payment['payment_status'] ?? '') !== 'unpaid'
        ) {
            throw new RuntimeException('Payment state is not safe to cancel.');
        }
        try {
            $payment = $this->provider->expireCheckoutSession($attempt->stripe_checkout_session_id);
        } catch (Throwable) {
            // A timeout may hide either successful expiry or concurrent payment. Retrieve before deciding.
            $payment = $this->provider->retrieveCheckoutSession($attempt->stripe_checkout_session_id);
        }
        if (!PaymentConfirmationService::matches($attempt, $payment)) {
            throw new RuntimeException('Cancellation response could not be verified.');
        }
        if (
            !(($payment['status'] ?? '') === 'expired' && ($payment['payment_status'] ?? '') === 'unpaid')
            && !(($payment['status'] ?? '') === 'complete' && ($payment['payment_status'] ?? '') === 'paid')
        ) {
            if (($payment['status'] ?? '') === 'complete') {
                return 'processing';
            }
            throw new RuntimeException('Cancellation is unconfirmed. The stock reservation was retained.');
        }
        (new PaymentConfirmationService($this->tables))->confirm($payment);
        $sessions->getConnection()->transactional(function () use ($sessions, $id): void {
            $closed = $sessions->find()->where(['id' => $id])->epilog('FOR UPDATE')->firstOrFail();
            if ($closed->status === 'expired') {
                $closed->failure_code = 'admin_cancelled';
                $closed->completed_at ??= DateTime::now();
                $sessions->saveOrFail($closed);
            }
        });

        return (string)$sessions->get($id)->status;
    }
}
