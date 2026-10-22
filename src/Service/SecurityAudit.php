<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\ServerRequest;
use Cake\Log\Log;

/** Only fixed event metadata is accepted; payloads, URLs and recovery proofs are excluded. */
class SecurityAudit
{
    /** Write structured audit metadata with an optional pseudonymous account hint. */
    public static function record(string $event, ServerRequest $request, array $metadata = [], string $email = ''): void
    {
        $data = ['event' => $event, 'ip' => $request->clientIp()];
        foreach (['admin_id', 'resource_id', 'controller', 'action', 'status', 'scope'] as $key) {
            if (isset($metadata[$key])) {
                $data[$key] = $metadata[$key];
            }
        }
        if ($email !== '') {
            $data['account_hint'] = hash('sha256', mb_strtolower(trim($email)));
        }
        Log::info(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), ['scope' => ['auth']]);
    }
}
