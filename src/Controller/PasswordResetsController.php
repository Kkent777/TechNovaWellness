<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthenticationRateLimiter;
use App\Service\PasswordResetCodeService;
use App\Service\RecaptchaService;
use App\Service\SecurityAudit;
use App\Validation\PasswordPolicy;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Throwable;

class PasswordResetsController extends AppController
{
    /** Public recovery endpoints still enforce CSRF, rate limits and challenge proofs. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['request', 'verify', 'reset']);
        $this->set(['recoveryBase' => $this->base(), 'accountRole' => $this->role()]);
    }

    /** Start a role-specific recovery flow without disclosing account existence. */
    public function request(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            $email = mb_strtolower(trim($this->field('email')));
            if (!$this->rateAllowed('request', $email, 5, 3600)) {
                $this->Flash->error('Too many requests. Please try again later.');

                return null;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->Flash->error('Enter a valid email address.');

                return null;
            }
            if (!$recaptcha->verify($this->field('g-recaptcha-response'))) {
                $this->Flash->error('Please complete the security check.');

                return null;
            }
            $session = $this->request->getSession();
            $session->delete($this->sessionKey());
            try {
                SecurityAudit::record('recovery_' . $this->role() . '_requested', $this->request, [], $email);
                $challenge = $this->service()->request($email);
            } catch (Throwable) {
                $this->Flash->error('Password reset is unavailable right now. Please try again later.');

                return null;
            }
            $session->write($this->sessionKey(), ['challenge' => $challenge]);
            $this->Flash->success('If an active account matches that email, a verification code has been sent.');

            return $this->redirect($this->base() . '/reset-password/verify');
        }

        return null;
    }

    /** A maximum of five guesses is enforced in the database, not just this session. */
    public function verify(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $session = $this->request->getSession();
        $challenge = (string)$session->read($this->sessionKey() . '.challenge');
        if ($challenge === '') {
            return $this->redirect($this->base() . '/forgot-password');
        }
        if ($this->request->is('post')) {
            if (!$this->rateAllowed('verify', $challenge, 10, 900)) {
                $this->Flash->error('Too many attempts. Request a new code.');

                return null;
            }
            $proof = $this->service()->verify($challenge, trim($this->field('code')));
            if ($proof === null) {
                $this->Flash->error(
                    'The code is incorrect, expired or has reached its attempt limit. Request a new code if needed.',
                );

                return null;
            }
            $session->renew();
            $session->write($this->sessionKey() . '.proof', $proof);

            return $this->redirect($this->base() . '/reset-password');
        }

        return null;
    }

    /** Finish only after verification and clear the recovery session on success. */
    public function reset(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $session = $this->request->getSession();
        $state = $session->read($this->sessionKey());
        if (!is_array($state) || empty($state['proof']) || empty($state['challenge'])) {
            return $this->redirect($this->base() . '/reset-password/verify');
        }
        if ($this->request->is('post')) {
            $password = $this->field('password');
            if (!PasswordPolicy::isStrong($password)) {
                $this->Flash->error(PasswordPolicy::MESSAGE);

                return null;
            }
            if ($password !== $this->field('password_confirmation')) {
                $this->Flash->error('Passwords must match.');

                return null;
            }
            try {
                $saved = $this->service()->reset($state['challenge'], $state['proof'], $password);
            } catch (Throwable) {
                $this->Flash->error('Unable to save your password right now. Please try again later.');

                return null;
            }
            if (!$saved) {
                $session->delete($this->sessionKey());
                $this->Flash->error('This recovery session has expired or was already used. Request a new code.');

                return $this->redirect($this->base() . '/forgot-password');
            }
            SecurityAudit::record('recovery_' . $this->role() . '_completed', $this->request);
            $session->delete($this->sessionKey());
            $this->Authentication->logout();
            $session->delete('Auth');
            $session->renew();
            $this->Flash->success('Your password has been reset. Please log in with your new password.');

            return $this->redirect($this->base() . '/login');
        }

        return null;
    }

    /** The route path, never user-submitted account IDs, selects the role. */
    private function role(): string
    {
        return str_starts_with($this->request->getPath(), '/admin/') ? 'admin' : 'customer';
    }

    /** Keep administrator and customer recovery URLs separate. */
    private function base(): string
    {
        return $this->role() === 'admin' ? '/admin' : '';
    }

    /** Separate recovery state for each account type. */
    private function sessionKey(): string
    {
        return 'PasswordRecovery.' . $this->role();
    }

    /** Construct a service with server-selected account ownership. */
    private function service(): PasswordResetCodeService
    {
        return new PasswordResetCodeService(
            $this->fetchTable($this->role() === 'admin' ? 'Admins' : 'Customers'),
            $this->fetchTable('PasswordResetCodes'),
            $this->role(),
        );
    }

    /** Reject arrays while preserving intentional whitespace in passwords. */
    private function field(string $name): string
    {
        $value = $this->request->getData($name);

        return is_string($value) ? $value : '';
    }

    /** Bound request volume for each recovery stage and role. */
    private function rateAllowed(string $stage, string $hint, int $limit, int $window): bool
    {
        $allowed = (new AuthenticationRateLimiter())->consume(
            'recovery_' . $this->role() . '_' . $stage,
            $this->request->clientIp(),
            $hint,
            $limit,
            $window,
        );
        if (!$allowed) {
            // The hint may be a recovery challenge, so never include it in logs.
            SecurityAudit::record('recovery_rate_limit_rejected', $this->request, [
                'scope' => 'recovery_' . $this->role() . '_' . $stage,
            ]);
        }

        return $allowed;
    }
}
