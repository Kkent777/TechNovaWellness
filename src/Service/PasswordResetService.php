<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\PasswordResetTokensTable;
use Cake\I18n\DateTime;
use Cake\Mailer\Mailer;
use Cake\ORM\Table;

/** Issues and consumes hashed, single-use account password-reset tokens. */
class PasswordResetService
{
    /** Configure password-reset persistence and absolute application URL. */
    public function __construct(
        private readonly Table $accounts,
        private readonly PasswordResetTokensTable $tokens,
        private readonly string $baseUrl,
        private readonly string $ownerField = 'admin_id',
        private readonly string $resetPath = '/admin/reset-password/',
        private readonly string $accountLabel = 'administrator',
    ) {
    }

    /**
     * Send a reset link for an active administrator. Unknown and inactive accounts are ignored.
     *
     * The configured passwordReset transport is a local non-delivery transport by default.
     */
    public function request(string $email): void
    {
        $alias = $this->accounts->getAlias();
        $email = mb_strtolower(trim($email));
        $account = $this->accounts->find('active')->where([$alias . '.email' => $email])->first();
        if (!$account) {
            return;
        }

        $now = DateTime::now();
        $token = bin2hex(random_bytes(32));
        $this->tokens->getConnection()->transactional(function () use ($account, $now, $token): void {
            $expiresAt = $now->modify('+1 hour');
            $this->tokens->updateAll(
                ['used_at' => $now],
                [$this->ownerField => $account->id, 'used_at IS' => null],
            );
            $resetToken = $this->tokens->newEntity([
                $this->ownerField => $account->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expiresAt,
            ]);
            $this->tokens->saveOrFail($resetToken);
        });

        $url = rtrim($this->baseUrl, '/') . $this->resetPath . $token;
        (new Mailer('passwordReset'))
            ->setTo($account->email)
            ->setSubject('Reset your ' . $this->accountLabel . ' password')
            ->setEmailFormat('text')
            ->deliver("Use this one-time link to reset your password:\n{$url}\n\nThis link expires in one hour.");
    }

    /** Consume a valid token once and save a password validated by the Admins table rules. */
    public function reset(string $token, string $password): bool
    {
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            return false;
        }

        return $this->tokens->getConnection()->transactional(function () use ($token, $password): bool {
            $now = DateTime::now();
            $resetToken = $this->tokens->find()
                ->where([
                    'PasswordResetTokens.token_hash' => hash('sha256', $token),
                    'PasswordResetTokens.used_at IS' => null,
                    'PasswordResetTokens.expires_at >' => $now,
                ])
                ->first();
            if (!$resetToken) {
                return false;
            }
            $alias = $this->accounts->getAlias();
            $accountId = $resetToken->get($this->ownerField);
            $account = $this->accounts->find('active')->where([$alias . '.id' => $accountId])->first();
            if (!$account) {
                return false;
            }

            $account = $this->accounts->patchEntity($account, ['password' => $password], [
                'validate' => 'passwordReset', 'fields' => ['password'],
            ]);
            if ($account->getErrors()) {
                return false;
            }

            $claimed = $this->tokens->updateAll(
                ['used_at' => $now],
                ['id' => $resetToken->id, 'used_at IS' => null, 'expires_at >' => $now],
            );
            if ($claimed !== 1) {
                return false;
            }

            $this->accounts->saveOrFail($account);

            return true;
        });
    }
}
