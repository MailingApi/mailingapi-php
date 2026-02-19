<?php

declare(strict_types=1);

namespace MailingAPI\Exceptions;

/**
 * Raised when rate limit is exceeded (429).
 */
class RateLimitException extends ApiException
{
    /**
     * Get the number of seconds to wait before retrying.
     */
    public function getRetryAfter(): ?int
    {
        return $this->responseBody['error']['retry_after'] ?? null;
    }
}
