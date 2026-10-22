<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

class StripeRequestException extends RuntimeException
{
    /** Record whether the provider definitively rejected the request. */
    public function __construct(public readonly bool $definitive)
    {
        parent::__construct(
            'The payment provider could not complete this request. Please check its status before retrying.',
        );
    }
}
