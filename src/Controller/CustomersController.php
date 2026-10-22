<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\CustomersTable;
use App\Service\AuthenticationRateLimiter;
use App\Service\PasswordResetService;
use App\Service\RecaptchaService;
use App\Service\SecurityAudit;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\ORM\Exception\PersistenceFailedException;
use Cake\Routing\Router;
use PDOException;

class CustomersController extends AppController
{
    /** Permit public registration and customer login. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated([
            'login', 'register', 'forgotPassword', 'resetPassword',
        ]);
    }

    /** Authenticate an active customer. */
    public function login(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $session = $this->request->getSession();
        $role = $session->read('Auth.role');
        if ($role === 'admin') {
            $this->endIdentity();
            $this->Flash->info('Please log in with a customer account to continue.');

            return $this->redirect('/login');
        }
        if ($role === 'customer') {
            return $this->redirect('/products');
        }

        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            $email = mb_strtolower(trim($this->formString('email')));
            $this->formString('password');
            if (!$this->consumeRateLimit('customer_login', $email, 10, 900)) {
                $this->Flash->error('Too many login attempts. Please try again later.');

                return null;
            }
            if (!$recaptcha->verify($this->formString('g-recaptcha-response'))) {
                $this->Flash->error('Please complete the security check.');

                return null;
            }
            $result = $this->Authentication->getResult();
            if ($result?->isValid()) {
                $customer = $result->getData();
                $session->renew();
                $this->Authentication->setIdentity($customer);
                $session->write('Auth', [
                    'id' => (int)$customer->id,
                    'email' => (string)$customer->email,
                    'active' => (bool)$customer->active,
                    'role' => 'customer',
                    'customer_id' => (int)$customer->id,
                ]);

                return $this->redirect($this->safeRedirect());
            }
            SecurityAudit::record('customer_login_failed', $this->request, [], $email);
            $this->Flash->error('Invalid email or password.');
        }

        return null;
    }

    /** Register a new customer with a hashed password. */
    public function register(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        $customer = $this->Customers->newEmptyEntity();
        if ($this->request->is('post')) {
            $email = mb_strtolower(trim($this->formString('email')));
            $data = [];
            foreach (['email', 'password', 'password_confirmation'] as $field) {
                $data[$field] = $this->formString($field);
            }
            $customer = $this->Customers->patchEntity($customer, $data, [
                'fields' => ['email', 'password', 'password_confirmation'],
            ]);
            $rateAllowed = $this->consumeRateLimit('customer_register', $email, 5, 3600);
            if (!$rateAllowed) {
                $this->Flash->error('Too many registration attempts. Please try again later.');
            }
            if (!$recaptcha->verify($this->formString('g-recaptcha-response'))) {
                $customer->setError('recaptcha', 'Please complete the security check.');
            }
            $saveFailed = false;
            try {
                if ($rateAllowed && !$customer->hasErrors() && $this->Customers->save($customer)) {
                    $this->Flash->success('Account created. Please log in.');

                    return $this->redirect('/login');
                }
                $saveFailed = $rateAllowed && !$customer->hasErrors();
            } catch (PDOException | PersistenceFailedException $exception) {
                $duplicate = false;
                for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
                    if (
                        $cause instanceof PDOException &&
                        (($cause->errorInfo[1] ?? null) === 1062 || (string)$cause->getCode() === '23505')
                    ) {
                        $duplicate = true;
                    }
                }
                if ($duplicate) {
                    $customer->setError('email', CustomersTable::DUPLICATE_EMAIL_MESSAGE);
                } else {
                    $saveFailed = true;
                }
            }
            $this->Flash->error($saveFailed
                ? 'Your account could not be created right now. Please try again later.'
                : 'Please correct the highlighted fields.');
        }
        $this->set(compact('customer'));

        return null;
    }

    /** Accept a customer reset request without disclosing account existence. */
    public function forgotPassword(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $recaptcha = new RecaptchaService();
        $this->set('recaptchaSiteKey', $recaptcha->siteKey());
        if ($this->request->is('post')) {
            $email = mb_strtolower(trim($this->formString('email')));
            if (!$this->consumeRateLimit('customer_forgot', $email, 5, 3600)) {
                $this->Flash->error('Too many requests. Please try again later.');

                return null;
            }
            if (!$recaptcha->verify($this->formString('g-recaptcha-response'))) {
                $this->Flash->error('Please complete the security check.');

                return null;
            }
            if ($email !== '') {
                SecurityAudit::record('customer_reset_requested', $this->request, [], $email);
                $this->getPasswordResetService()->request($email);
            }
            $this->Flash->success(
                'If an active customer account matches that email address, password reset instructions have been sent.',
            );

            return $this->redirect('/login');
        }

        return null;
    }

    /** Consume a valid one-time customer reset token. */
    public function resetPassword(string $token): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        if ($this->request->is('post')) {
            $password = $this->formString('password');
            if ($password !== $this->formString('password_confirmation')) {
                $this->Flash->error('Passwords must match.');

                return null;
            }
            if ($this->getPasswordResetService()->reset($token, $password)) {
                SecurityAudit::record('customer_reset_completed', $this->request);
                $this->Flash->success('Your password has been reset. Please log in.');

                return $this->redirect('/login');
            }
            $this->Flash->error(
                'This password-reset link is invalid or expired, or the password does not meet the required rules.',
            );
        }

        return null;
    }

    /** End the customer session. */
    public function logout(): Response
    {
        $this->request->allowMethod(['post']);
        $this->Authentication->logout();
        $this->request->getSession()->delete('Auth');
        $this->request->getSession()->renew();
        $this->Flash->success('You have been logged out.');

        return $this->redirect('/');
    }

    /** Reject non-text input before normalization and form rendering. */
    private function formString(string $field): string
    {
        $value = $this->request->getData($field);
        if (!is_string($value)) {
            $this->setRequest($this->request->withData($field, ''));

            return '';
        }

        return $value;
    }

    /** Return a safe in-app destination after login. */
    private function safeRedirect(): string
    {
        $redirect = $this->request->getData('redirect') ?? $this->request->getQuery('redirect');
        if (!is_string($redirect) || !preg_match('#\A/(?!/)[A-Za-z0-9._~!$&\'()*+,;=:@/?-]*\z#D', $redirect)) {
            return '/products';
        }

        return $redirect;
    }

    /** Build the shared reset service for customer-owned tokens. */
    private function getPasswordResetService(): PasswordResetService
    {
        return new PasswordResetService(
            $this->Customers,
            $this->fetchTable('PasswordResetTokens'),
            Router::url('/', true),
            'customer_id',
            '/reset-password/',
            'customer',
        );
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

    /** Clear only identity state, preserve cart data, and rotate the session identifier. */
    private function endIdentity(): void
    {
        $this->Authentication->logout();
        $this->request->getSession()->delete('Auth');
        $this->request->getSession()->renew();
    }
}
