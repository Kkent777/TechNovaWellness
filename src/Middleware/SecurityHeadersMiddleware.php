<?php
declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /** Wrap error responses too; trust the actual HTTPS URI, not arbitrary forwarding headers. */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $nonce = base64_encode(random_bytes(24));
        $response = $handler->handle($request->withAttribute('cspScriptNonce', $nonce));
        $policy = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; "
            . "script-src 'self' 'nonce-" . $nonce . "' https://www.google.com/recaptcha/ "
            . 'https://www.gstatic.com/recaptcha/ https://js.stripe.com; '
            . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; "
            . "frame-src 'self' https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/ "
            . 'https://js.stripe.com https://hooks.stripe.com; '
            . "connect-src 'self' https://www.google.com/recaptcha/ https://api.stripe.com; "
            . "form-action 'self' https://checkout.stripe.com";
        $response = $response->withHeader('Content-Security-Policy', $policy)
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($request->getUri()->getScheme() === 'https') {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
