<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthenticationRateLimiter;
use App\Service\PasswordResetService;
use App\Service\RecaptchaService;
use App\Service\SecurityAudit;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Routing\Router;

class AdminsController extends AppController
{
    /** Allow guests to reach the private login form. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['login', 'forgotPassword', 'resetPassword']);
    }

    /** Authenticate an active administrator. */
    public function login(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $session = $this->request->getSession();
        if ($session->read('Auth.role') === 'customer') {
            $this->endCurrentSession();
            $this->Flash->info('Please log in with an administrator account to continue.');

            return $this->redirect('/admin/login');
        }

        if (!$this->request->is('post') && $this->request->getAttribute('identity')) {
            if ($session->read('Auth.role') === 'admin') {
                return $this->redirect('/admin/enquiries');
            }

            // Customer and administrator identities use separate tables. Clear a
            // customer session before presenting the administrator login form.
            $this->endCurrentSession();
            $this->Flash->info('Please log in with an administrator account to continue.');

            return $this->redirect('/admin/login');
        }
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            $email = mb_strtolower(trim((string)$this->request->getData('email')));
            if (!$this->consumeRateLimit('admin_login', $email, 10, 900)) {
                $this->Flash->error('Too many login attempts. Please try again later.');

                return null;
            }
            if (!$recaptcha->verify((string)$this->request->getData('g-recaptcha-response'))) {
                $this->Flash->error('Please complete the security check.');

                return null;
            }
            $result = $this->Authentication->getResult();
            if ($result?->isValid()) {
                $target = $this->safeInternalRedirect();
                $session->renew();
                $this->Authentication->setIdentity($result->getData());
                $session->write('Auth.role', 'admin');

                return $this->redirect($target);
            }
            SecurityAudit::record('admin_login_failed', $this->request, [], $email);
            $this->Flash->error('Invalid email or password.');
        }

        return null;
    }

    /** End the administrator session. */
    public function logout(): Response
    {
        $this->request->allowMethod(['post']);
        $this->Authentication->logout();
        $this->request->getSession()->delete('Auth');
        $this->request->getSession()->renew();
        $this->Flash->success('You have been logged out.');

        return $this->redirect('/admin/login');
    }

    /** Accept a password-reset request without revealing whether an account exists. */
    public function forgotPassword(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            if (!$recaptcha->verify((string)$this->request->getData('g-recaptcha-response'))) {
                $this->Flash->error('Please complete the security check.');

                return null;
            }
            $email = mb_strtolower(trim((string)$this->request->getData('email')));
            if (!$this->consumeRateLimit('admin_forgot', $email, 5, 3600)) {
                $this->Flash->error('Too many requests. Please try again later.');

                return null;
            }
            if ($email !== '') {
                SecurityAudit::record('admin_reset_requested', $this->request, [], $email);
                $this->getPasswordResetService()->request($email);
            }
            $this->Flash->success(
                'If an active administrator account matches that email address, '
                . 'password reset instructions have been sent.',
            );

            return $this->redirect('/admin/login');
        }

        return null;
    }

    /** Validate and consume a one-time reset token before changing a password. */
    public function resetPassword(string $token): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        if ($this->request->is('post')) {
            $password = (string)$this->request->getData('password');
            $confirmation = (string)$this->request->getData('password_confirmation');
            if ($password !== $confirmation) {
                $this->Flash->error('Passwords must match.');

                return null;
            }
            if ($this->getPasswordResetService()->reset($token, $password)) {
                SecurityAudit::record('admin_reset_completed', $this->request);
                $this->Flash->success('Your password has been reset. Please log in.');

                return $this->redirect('/admin/login');
            }
            $this->Flash->error(
                'This password-reset link is invalid or expired, '
                . 'or the password does not meet the required rules.',
            );
        }

        return null;
    }

    /** Create the password-reset service using the configured ORM tables. */
    private function getPasswordResetService(): PasswordResetService
    {
        return new PasswordResetService(
            $this->fetchTable('Admins'),
            $this->fetchTable('PasswordResetTokens'),
            Router::url('/', true),
        );
    }

    /** Return a validated in-app redirect path or the default administration page. */
    private function safeInternalRedirect(): string
    {
        $redirect = $this->request->getData('redirect') ?? $this->request->getQuery('redirect');
        if ($redirect === null || $redirect === '') {
            return '/admin/enquiries';
        }
        if (!is_string($redirect)) {
            return '/admin/enquiries';
        }

        $isSafe = (bool)preg_match(
            '#\A/(?!/)[A-Za-z0-9._~!$&\'()*+,;=:@/-]*\z#D',
            $redirect,
        );
        if (!$isSafe) {
            return '/admin/enquiries';
        }

        $cakeRedirect = $this->Authentication->getLoginRedirect();

        return $cakeRedirect === $redirect ? $cakeRedirect : $redirect;
    }

    /** Remove an existing customer identity before an administrator signs in. */
    private function endCurrentSession(): void
    {
        $this->Authentication->logout();
        $this->request->getSession()->delete('Auth');
        $this->request->getSession()->renew();
    }

    /** Apply the shared server-side authentication throttle. */
    private function consumeRateLimit(string $scope, string $email, int $limit, int $window): bool
    {
        $allowed = (new AuthenticationRateLimiter())->consume(
            $scope,
            $this->request->clientIp(),
            $email,
            $limit,
            $window,
        );
        if (!$allowed) {
            SecurityAudit::record('rate_limit_rejected', $this->request, ['scope' => $scope], $email);
        }

        return $allowed;
    }
}
