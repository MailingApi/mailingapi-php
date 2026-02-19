<?php

declare(strict_types=1);

namespace MailingAPI\Exceptions;

use Exception;
use Throwable;

/**
 * Base exception for all MailingAPI errors.
 */
class ApiException extends Exception
{
    protected int $statusCode;
    protected ?array $responseBody;

    public function __construct(
        string $message,
        int $statusCode = 0,
        ?array $responseBody = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    /**
     * Get the HTTP status code from the API response.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the full response body from the API.
     */
    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }

    /**
     * Get error code from response if available.
     */
    public function getErrorCode(): ?string
    {
        return $this->responseBody['error']['code'] ?? null;
    }

    /**
     * Get validation errors if available.
     */
    public function getValidationErrors(): array
    {
        return $this->responseBody['error']['details'] ?? [];
    }

    /**
     * Create exception from HTTP response.
     */
    public static function fromResponse(int $statusCode, ?array $body, ?Throwable $previous = null): self
    {
        $message = $body['error']['message'] ?? 'Unknown API error';

        return match (true) {
            $statusCode === 401 => new AuthenticationException($message, $statusCode, $body, $previous),
            $statusCode === 403 => new AuthorizationException($message, $statusCode, $body, $previous),
            $statusCode === 404 => new NotFoundException($message, $statusCode, $body, $previous),
            $statusCode === 422 => new ValidationException($message, $statusCode, $body, $previous),
            $statusCode === 429 => new RateLimitException($message, $statusCode, $body, $previous),
            $statusCode >= 500 => new ServerException($message, $statusCode, $body, $previous),
            default => new self($message, $statusCode, $body, $previous),
        };
    }
}
