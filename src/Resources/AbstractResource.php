<?php

declare(strict_types=1);

namespace MailingAPI\Resources;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use MailingAPI\Exceptions\ApiException;
use Psr\Http\Message\ResponseInterface;

/**
 * Base class for API resources.
 */
abstract class AbstractResource
{
    public function __construct(
        protected readonly ClientInterface $client,
    ) {
    }

    /**
     * Make a GET request.
     *
     * @throws ApiException
     */
    protected function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, ['query' => $query]);
    }

    /**
     * Make a POST request.
     *
     * @throws ApiException
     */
    protected function post(string $path, array $data = []): array
    {
        return $this->request('POST', $path, ['json' => $data]);
    }

    /**
     * Make a PUT request.
     *
     * @throws ApiException
     */
    protected function put(string $path, array $data = []): array
    {
        return $this->request('PUT', $path, ['json' => $data]);
    }

    /**
     * Make a PATCH request.
     *
     * @throws ApiException
     */
    protected function patch(string $path, array $data = []): array
    {
        return $this->request('PATCH', $path, ['json' => $data]);
    }

    /**
     * Make a DELETE request.
     *
     * @throws ApiException
     */
    protected function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }

    /**
     * Make an HTTP request.
     *
     * @throws ApiException
     */
    protected function request(string $method, string $path, array $options = []): array
    {
        try {
            $response = $this->client->request($method, $path, $options);
            return $this->parseResponse($response);
        } catch (RequestException $e) {
            $response = $e->getResponse();
            if ($response !== null) {
                $body = $this->parseResponse($response);
                throw ApiException::fromResponse(
                    $response->getStatusCode(),
                    $body,
                    $e
                );
            }
            throw new ApiException($e->getMessage(), 0, null, $e);
        } catch (GuzzleException $e) {
            throw new ApiException($e->getMessage(), 0, null, $e);
        }
    }

    /**
     * Parse JSON response.
     */
    protected function parseResponse(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();

        if (empty($body)) {
            return [];
        }

        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        return $data;
    }
}
