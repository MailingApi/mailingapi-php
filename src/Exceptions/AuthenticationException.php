<?php

declare(strict_types=1);

namespace MailingAPI\Exceptions;

/**
 * Raised when authentication fails (401).
 *
 * This typically means the API key is invalid or missing.
 */
class AuthenticationException extends ApiException
{
}
