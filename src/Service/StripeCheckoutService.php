<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Http\Client;
use RuntimeException;

/** Small Stripe Checkout client limited to the endpoints used by Iteration 1. */
class StripeCheckoutService
{
    private const API_BASE = 'https://api.stripe.com';

    private string $secretKey;

    private string $webhookSecret;

    /** Load private Stripe configuration without exposing it to templates. */
    public function __construct(?string $secretKey = null, ?string $webhookSecret = null)
    {
        $this->secretKey = $secretKey ?? (string)Configure::read('Stripe.secretKey');
        $this->webhookSecret = $webhookSecret ?? (string)Configure::read('Stripe.webhookSecret');
    }

    /** Report whether a Stripe Test Mode secret is available. */
    public function isCheckoutConfigured(): bool
    {
        return str_starts_with($this->secretKey, 'sk_test_');
    }

    /** Report whether webhook signature verification is available. */
    public function isWebhookConfigured(): bool
    {
        return str_starts_with($this->webhookSecret, 'whsec_');
    }

    /**
     * @param array<int, array{id:int, name:string, unit_amount:int, quantity:int}> $items
     * @return array<string, mixed>
     */
    public function createCheckoutSession(
        array $items,
        int $customerId,
        string $successUrl,
        string $cancelUrl,
    ): array {
        return $this->request(
            'POST',
            '/v1/checkout/sessions',
            $this->checkoutForm($items, $customerId, $successUrl, $cancelUrl),
        );
    }

    /**
     * Build Stripe's bracketed form fields without PHP treating them as string offsets.
     *
     * @param array<int, array{id:int, name:string, unit_amount:int, quantity:int}> $items
     * @return array<string, string>
     */
    protected function checkoutForm(
        array $items,
        int $customerId,
        string $successUrl,
        string $cancelUrl,
    ): array {
        $form = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string)$customerId,
            'metadata[customer_id]' => (string)$customerId,
        ];
        foreach ($items as $index => $item) {
            $prefix = "line_items[$index]";
            $form["{$prefix}[price_data][currency]"] = 'aud';
            $form["{$prefix}[price_data][unit_amount]"] = (string)$item['unit_amount'];
            $form["{$prefix}[price_data][product_data][name]"] = $item['name'];
            $form["{$prefix}[price_data][product_data][metadata][product_id]"] = (string)$item['id'];
            $form["{$prefix}[quantity]"] = (string)$item['quantity'];
        }

        return $form;
    }

    /** @return array<string,string> */
    public function checkoutPayload(array $items, int $customerId, string $successUrl, string $cancelUrl): array
    {
        return $this->checkoutForm($items, $customerId, $successUrl, $cancelUrl) + [
            'payment_method_types[0]' => 'card',
            'shipping_options[0][shipping_rate_data][type]' => 'fixed_amount',
            'shipping_options[0][shipping_rate_data][fixed_amount][amount]' => '0',
            'shipping_options[0][shipping_rate_data][fixed_amount][currency]' => 'aud',
            'shipping_options[0][shipping_rate_data][display_name]' => 'Free delivery',
        ];
    }

    /** @return array<string,mixed> */
    public function createSessionFromPayload(array $payload, string $requestKey): array
    {
        return $this->request('POST', '/v1/checkout/sessions', $payload, $requestKey);
    }

    /** @return array<string,mixed> */
    public function expireCheckoutSession(string $sessionId): array
    {
        if (!preg_match('/\Acs_test_[A-Za-z0-9_]+\z/', $sessionId)) {
            throw new RuntimeException('The checkout session is invalid.');
        }

        return $this->request('POST', '/v1/checkout/sessions/' . rawurlencode($sessionId) . '/expire');
    }

    /** @return array<string, mixed> */
    public function retrieveCheckoutSession(string $sessionId): array
    {
        if (!preg_match('/^cs_test_[A-Za-z0-9_]+$/', $sessionId)) {
            throw new RuntimeException('The checkout session is invalid.');
        }

        return $this->request('GET', '/v1/checkout/sessions/' . rawurlencode($sessionId));
    }

    /** @return array<string, mixed> */
    public function verifyWebhook(string $payload, string $signatureHeader, int $tolerance = 300): array
    {
        if (!$this->isWebhookConfigured()) {
            throw new RuntimeException('Stripe webhook verification is not configured.');
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$key][] = $value;
        }
        $timestamp = isset($parts['t'][0]) ? (int)$parts['t'][0] : 0;
        if ($timestamp <= 0 || abs(time() - $timestamp) > $tolerance) {
            throw new RuntimeException('Stripe webhook timestamp is invalid.');
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $this->webhookSecret);
        $valid = false;
        foreach ($parts['v1'] ?? [] as $signature) {
            $valid = $valid || hash_equals($expected, $signature);
        }
        if (!$valid) {
            throw new RuntimeException('Stripe webhook signature is invalid.');
        }

        $event = json_decode($payload, true);
        if (!is_array($event) || !isset($event['type'], $event['data']['object'])) {
            throw new RuntimeException('Stripe webhook payload is invalid.');
        }

        return $event;
    }

    /** @return array<string, mixed> */
    private function request(string $method, string $path, array $data = [], ?string $requestKey = null): array
    {
        if (!$this->isCheckoutConfigured()) {
            throw new RuntimeException('Stripe Test Mode is not configured.');
        }

        $client = new Client(['timeout' => 20]);
        $options = ['headers' => ['Authorization' => 'Bearer ' . $this->secretKey]];
        if ($requestKey !== null) {
            $options['headers']['Idempotency-Key'] = $requestKey;
        }
        $response = $method === 'POST'
            ? $client->post(self::API_BASE . $path, $data, $options)
            : $client->get(self::API_BASE . $path, [], $options);
        if (!$response->isOk()) {
            // Only a validation rejection conclusively means no Session was created.
            $definitive = in_array($response->getStatusCode(), [400, 401, 403, 404, 422], true);
            throw new StripeRequestException($definitive);
        }
        $result = $response->getJson();
        if (!is_array($result)) {
            throw new StripeRequestException(false);
        }

        return $result;
    }
}
