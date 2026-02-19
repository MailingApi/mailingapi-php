<?php

declare(strict_types=1);

namespace MailingAPI\Resources;

use MailingAPI\Models\Webhook;
use MailingAPI\Models\PaginatedResponse;
use MailingAPI\Exceptions\ApiException;

/**
 * Webhooks resource for managing webhook configurations.
 */
class Webhooks extends AbstractResource
{
    /**
     * Available webhook events.
     */
    public const EVENT_MESSAGE_SENT = 'message.sent';
    public const EVENT_MESSAGE_DELIVERED = 'message.delivered';
    public const EVENT_MESSAGE_BOUNCED = 'message.bounced';
    public const EVENT_MESSAGE_COMPLAINED = 'message.complained';
    public const EVENT_MESSAGE_OPENED = 'message.opened';
    public const EVENT_MESSAGE_CLICKED = 'message.clicked';

    /**
     * List all webhooks.
     *
     * @param array{page?: int, per_page?: int} $params Query parameters
     * @return PaginatedResponse<Webhook>
     * @throws ApiException
     */
    public function list(array $params = []): PaginatedResponse
    {
        $response = $this->get('/v1/webhooks', $params);

        return PaginatedResponse::fromArray(
            $response,
            fn(array $data) => Webhook::fromArray($data)
        );
    }

    /**
     * Create a new webhook.
     *
     * @param string $url Webhook endpoint URL
     * @param string[] $events Events to subscribe to
     * @param bool $enabled Whether webhook is enabled
     * @throws ApiException
     */
    public function create(string $url, array $events, bool $enabled = true): Webhook
    {
        $response = $this->post('/v1/webhooks', [
            'url' => $url,
            'events' => $events,
            'enabled' => $enabled,
        ]);

        return Webhook::fromArray($response['data'] ?? $response);
    }

    /**
     * Get a webhook by ID.
     *
     * @throws ApiException
     */
    public function get(string $id): Webhook
    {
        $response = $this->get("/v1/webhooks/{$id}");

        return Webhook::fromArray($response['data'] ?? $response);
    }

    /**
     * Update a webhook.
     *
     * @param array{url?: string, events?: string[], enabled?: bool} $data Data to update
     * @throws ApiException
     */
    public function update(string $id, array $data): Webhook
    {
        $response = $this->patch("/v1/webhooks/{$id}", $data);

        return Webhook::fromArray($response['data'] ?? $response);
    }

    /**
     * Delete a webhook.
     *
     * @throws ApiException
     */
    public function delete(string $id): bool
    {
        $this->delete("/v1/webhooks/{$id}");
        return true;
    }

    /**
     * Enable a webhook.
     *
     * @throws ApiException
     */
    public function enable(string $id): Webhook
    {
        return $this->update($id, ['enabled' => true]);
    }

    /**
     * Disable a webhook.
     *
     * @throws ApiException
     */
    public function disable(string $id): Webhook
    {
        return $this->update($id, ['enabled' => false]);
    }

    /**
     * Test a webhook by sending a test event.
     *
     * @throws ApiException
     */
    public function test(string $id): bool
    {
        $this->post("/v1/webhooks/{$id}/test");
        return true;
    }

    /**
     * Rotate webhook secret.
     *
     * @return array{secret: string}
     * @throws ApiException
     */
    public function rotateSecret(string $id): array
    {
        $response = $this->post("/v1/webhooks/{$id}/rotate-secret");
        return ['secret' => $response['secret'] ?? $response['data']['secret'] ?? ''];
    }

    /**
     * Verify webhook signature.
     *
     * @param string $payload Raw request body
     * @param string $signature Signature from X-MailingAPI-Signature header
     * @param string $secret Webhook secret
     */
    public static function verifySignature(string $payload, string $signature, string $secret): bool
    {
        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }
}
