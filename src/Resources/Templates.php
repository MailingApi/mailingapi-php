<?php

declare(strict_types=1);

namespace MailingAPI\Resources;

use MailingAPI\Models\Template;
use MailingAPI\Models\PaginatedResponse;
use MailingAPI\Exceptions\ApiException;

/**
 * Templates resource for managing email templates.
 */
class Templates extends AbstractResource
{
    /**
     * List all templates.
     *
     * @param array{page?: int, per_page?: int} $params Query parameters
     * @return PaginatedResponse<Template>
     * @throws ApiException
     */
    public function list(array $params = []): PaginatedResponse
    {
        $response = $this->get('/v1/templates', $params);

        return PaginatedResponse::fromArray(
            $response,
            fn(array $data) => Template::fromArray($data)
        );
    }

    /**
     * Create a new template.
     *
     * @param array{
     *     name: string,
     *     subject?: string,
     *     text?: string,
     *     html?: string,
     *     variables?: array<string, mixed>
     * } $data Template data
     * @throws ApiException
     */
    public function create(array $data): Template
    {
        $response = $this->post('/v1/templates', $data);

        return Template::fromArray($response['data'] ?? $response);
    }

    /**
     * Get a template by ID.
     *
     * @throws ApiException
     */
    public function get(string $id): Template
    {
        $response = $this->get("/v1/templates/{$id}");

        return Template::fromArray($response['data'] ?? $response);
    }

    /**
     * Update a template.
     *
     * @param array{
     *     name?: string,
     *     subject?: string,
     *     text?: string,
     *     html?: string,
     *     variables?: array<string, mixed>
     * } $data Template data to update
     * @throws ApiException
     */
    public function update(string $id, array $data): Template
    {
        $response = $this->patch("/v1/templates/{$id}", $data);

        return Template::fromArray($response['data'] ?? $response);
    }

    /**
     * Delete a template.
     *
     * @throws ApiException
     */
    public function delete(string $id): bool
    {
        $this->delete("/v1/templates/{$id}");
        return true;
    }

    /**
     * Render a template with variables.
     *
     * @param array<string, mixed> $variables Template variables
     * @return array{subject: string, text: string, html: string}
     * @throws ApiException
     */
    public function render(string $id, array $variables = []): array
    {
        $response = $this->post("/v1/templates/{$id}/render", ['variables' => $variables]);

        return [
            'subject' => $response['subject'] ?? $response['data']['subject'] ?? '',
            'text' => $response['text'] ?? $response['data']['text'] ?? '',
            'html' => $response['html'] ?? $response['data']['html'] ?? '',
        ];
    }
}
