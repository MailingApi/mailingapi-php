<?php

declare(strict_types=1);

namespace MailingAPI\Resources;

use MailingAPI\Models\Message;
use MailingAPI\Models\PaginatedResponse;
use MailingAPI\Models\SendMessageRequest;
use MailingAPI\Exceptions\ApiException;

/**
 * Messages resource for sending and managing emails.
 */
class Messages extends AbstractResource
{
    /**
     * Send a single email message.
     *
     * @param SendMessageRequest|array $message The message to send
     * @return array{id: string, status: string} Send result
     * @throws ApiException
     */
    public function send(SendMessageRequest|array $message): array
    {
        $data = $message instanceof SendMessageRequest
            ? json_decode(json_encode($message), true)
            : $message;

        $response = $this->post('/v1/messages/send', $data);

        return [
            'id' => $response['id'] ?? $response['data']['id'] ?? '',
            'status' => $response['status'] ?? $response['data']['status'] ?? 'queued',
        ];
    }

    /**
     * Send multiple email messages in a batch.
     *
     * @param array<SendMessageRequest|array> $messages Messages to send
     * @return array<array{id: string, status: string}> Send results
     * @throws ApiException
     */
    public function batch(array $messages): array
    {
        $data = array_map(function ($message) {
            return $message instanceof SendMessageRequest
                ? json_decode(json_encode($message), true)
                : $message;
        }, $messages);

        $response = $this->post('/v1/messages/batch', ['messages' => $data]);

        return array_map(function ($item) {
            return [
                'id' => $item['id'] ?? '',
                'status' => $item['status'] ?? 'queued',
            ];
        }, $response['data'] ?? $response);
    }

    /**
     * List sent messages with optional filters.
     *
     * @param array{
     *     page?: int,
     *     per_page?: int,
     *     status?: string,
     *     from?: string,
     *     to?: string,
     *     tag?: string,
     *     since?: string,
     *     until?: string
     * } $params Query parameters
     * @return PaginatedResponse<Message>
     * @throws ApiException
     */
    public function list(array $params = []): PaginatedResponse
    {
        $response = $this->get('/v1/messages', $params);

        return PaginatedResponse::fromArray(
            $response,
            fn(array $data) => Message::fromArray($data)
        );
    }

    /**
     * Get a single message by ID.
     *
     * @throws ApiException
     */
    public function get(string $id): Message
    {
        $response = $this->get("/v1/messages/{$id}");

        return Message::fromArray($response['data'] ?? $response);
    }

    /**
     * Cancel a scheduled message.
     *
     * @throws ApiException
     */
    public function cancel(string $id): bool
    {
        $this->post("/v1/messages/{$id}/cancel");
        return true;
    }

    /**
     * Get message events (opens, clicks, bounces, etc.).
     *
     * @return array<array{type: string, timestamp: string, data: array}>
     * @throws ApiException
     */
    public function events(string $id): array
    {
        $response = $this->get("/v1/messages/{$id}/events");
        return $response['data'] ?? $response;
    }
}
