<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\CheckoutService;
use App\Service\StripeCheckoutService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Core\Configure;
use Throwable;

/** Re-run safe provider reconciliation; suitable for a once-per-minute local scheduler. */
class CheckoutReconcileCommand extends Command
{
    /** Reconcile unresolved checkouts and report attempts requiring further review. */
    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        $baseUrl = (string)Configure::read('App.fullBaseUrl');
        $stripe = new StripeCheckoutService();
        if ($baseUrl === '' || !$stripe->isCheckoutConfigured()) {
            $io->err('Configure the site URL and Stripe Test Mode before reconciliation.');

            return self::CODE_ERROR;
        }
        $service = new CheckoutService($this->getTableLocator(), $stripe);
        $query = $this->fetchTable('CheckoutSessions')->find()->where([
            'status IN' => ['creating', 'open', 'processing', 'review'],
        ])->orderByAsc('id');
        $failed = 0;
        foreach ($query as $attempt) {
            try {
                $service->reconcile((int)$attempt->id, $baseUrl);
                $io->out('Checked checkout #' . $attempt->id);
            } catch (Throwable) {
                $failed++;
                $io->err('Checkout #' . $attempt->id . ' still needs confirmation or review.');
            }
        }

        return $failed > 0 ? self::CODE_ERROR : self::CODE_SUCCESS;
    }
}
