<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\PasswordResetCodesTable;
use App\Validation\PasswordPolicy;
use Cake\I18n\DateTime;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\DebugTransport;
use Cake\ORM\Table;
use RuntimeException;

class PasswordResetCodeService
{
    /** The account table and role are selected by the controller, never the form. */
    public function __construct(
        private readonly Table $accounts,
        private readonly PasswordResetCodesTable $codes,
        private readonly string $role,
    ) {
    }

    /** Return a session-bound challenge, including for unknown accounts. */
    public function request(string $email): string
    {
        $mailer = new Mailer('passwordReset');
        if (get_class($mailer->getTransport()) === DebugTransport::class) {
            throw new RuntimeException(
                'A delivering or test inbox transport must be configured for password recovery.',
            );
        }
        $challenge = bin2hex(random_bytes(32));
        $account = $this->accounts->find('active')
            ->where(['email' => mb_strtolower(trim($email))])->first();
        if (!$account) {
            return $challenge;
        }
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = DateTime::now();
        $this->codes->getConnection()->transactional(function () use ($challenge, $account, $code, $now): void {
            $this->codes->updateAll(['used_at' => $now], [
                'account_id' => $account->id, 'role' => $this->role, 'used_at IS' => null,
            ]);
            $row = $this->codes->newEmptyEntity();
            $row->patch([
                'account_id' => $account->id, 'role' => $this->role,
                'challenge_hash' => hash('sha256', $challenge),
                'code_hash' => password_hash($code, PASSWORD_DEFAULT),
                'expires_at' => $now->modify('+15 minutes'), 'attempt_count' => 0,
            ]);
            $this->codes->saveOrFail($row);
        });
        $mailer->setTo($account->email)->setSubject('Your Tech Nova Wellness password reset code')
            ->setEmailFormat('both')->setViewVars(['code' => $code, 'role' => $this->role]);
        $mailer->viewBuilder()->setTemplate('password_reset_code');
        $mailer->deliver();

        return $challenge;
    }

    /** Atomically count guesses and return a separate proof after correct verification. */
    public function verify(string $challenge, string $code): ?string
    {
        $conditions = $this->activeConditions($challenge) + ['attempt_count <' => 5, 'proof_hash IS' => null];
        // The conditional increment serializes concurrent guesses against one challenge.
        $query = $this->codes->updateQuery();
        $affected = $query->set(['attempt_count' => $query->expr('attempt_count + 1')])
            ->where($conditions)->execute()->rowCount();
        if ($affected !== 1) {
            return null;
        }
        $row = $this->codes->find()->where($this->activeConditions($challenge))->first();
        if (!$row || !preg_match('/\A[0-9]{6}\z/', $code) || !password_verify($code, $row->code_hash)) {
            return null;
        }
        $proof = bin2hex(random_bytes(32));
        $claimed = $this->codes->updateAll(
            ['proof_hash' => hash('sha256', $proof)],
            $this->activeConditions($challenge) + ['proof_hash IS' => null],
        );

        return $claimed === 1 ? $proof : null;
    }

    /** Verify ownership and consume the proof in the same transaction as the password change. */
    public function reset(string $challenge, string $proof, string $password): bool
    {
        if (!PasswordPolicy::isStrong($password) || strlen($proof) !== 64) {
            return false;
        }

        return $this->codes->getConnection()->transactional(function () use ($challenge, $proof, $password): bool {
            $conditions = $this->activeConditions($challenge) + ['proof_hash' => hash('sha256', $proof)];
            $row = $this->codes->find()->where($conditions)->first();
            if (!$row) {
                return false;
            }
            $account = $this->accounts->find('active')->where(['id' => $row->account_id])->first();
            if (!$account) {
                return false;
            }
            $account = $this->accounts->patchEntity($account, ['password' => $password], [
                'validate' => 'passwordReset', 'fields' => ['password'],
            ]);
            if ($account->hasErrors()) {
                return false;
            }
            if ($this->codes->updateAll(['used_at' => DateTime::now()], $conditions) !== 1) {
                return false;
            }
            $this->accounts->saveOrFail($account);

            return true;
        });
    }

    /** Role is part of every challenge lookup, including verification and consumption. */
    private function activeConditions(string $challenge): array
    {
        return ['challenge_hash' => hash('sha256', $challenge), 'role' => $this->role,
            'used_at IS' => null, 'expires_at >' => DateTime::now()];
    }
}
