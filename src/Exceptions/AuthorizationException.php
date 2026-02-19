<?php

declare(strict_types=1);

namespace MailingAPI\Exceptions;

/**
 * Raised when access is forbidden (403).
 *
 * This typically means the API key doesn't have permission for this action.
 */
class AuthorizationException extends ApiException
{
}
