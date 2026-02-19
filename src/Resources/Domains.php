<?php

declare(strict_types=1);

namespace MailingAPI\Resources;

use MailingAPI\Models\Domain;
use MailingAPI\Models\PaginatedResponse;
use MailingAPI\Exceptions\ApiException;

/**
 * Domains resource for managing sending domains.
 */
class Domains extends AbstractResource
{
    /**
     * List all domains.
     *
     * @param array{page?: int, per_page?: int} $params Query parameters
     * @return PaginatedResponse<Domain>
     * @throws ApiException
     */
    public function list(array $params = []): PaginatedResponse
    {
        $response = $this->get('/v1/domains', $params);

        return PaginatedResponse::fromArray(
            $response,
            fn(array $data) => Domain::fromArray($data)
        );
    }

    /**
     * Create a new domain.
     *
     * @param string $name Domain name (e.g., "example.com")
     * @throws ApiException
     */
    public function create(string $name): Domain
    {
        $response = $this->post('/v1/domains', ['name' => $name]);

        return Domain::fromArray($response['data'] ?? $response);
    }

    /**
     * Get a domain by ID.
     *
     * @throws ApiException
     */
    public function get(string $id): Domain
    {
        $response = $this->get("/v1/domains/{$id}");

        return Domain::fromArray($response['data'] ?? $response);
    }

    /**
     * Delete a domain.
     *
     * @throws ApiException
     */
    public function delete(string $id): bool
    {
        $this->delete("/v1/domains/{$id}");
        return true;
    }

    /**
     * Verify a domain's DNS records.
     *
     * @return array{verified: bool, dns_records: array}
     * @throws ApiException
     */
    public function verify(string $id): array
    {
        $response = $this->post("/v1/domains/{$id}/verify");

        return [
            'verified' => $response['verified'] ?? $response['data']['verified'] ?? false,
            'dns_records' => $response['dns_records'] ?? $response['data']['dns_records'] ?? [],
        ];
    }

    /**
     * Get DNS records required for domain verification.
     *
     * @return array<array{type: string, name: string, value: string, status: string}>
     * @throws ApiException
     */
    public function dnsRecords(string $id): array
    {
        $response = $this->get("/v1/domains/{$id}/dns-records");
        return $response['data'] ?? $response;
    }
}
