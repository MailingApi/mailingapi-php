<?php

declare(strict_types=1);

namespace MailingAPI\Exceptions;

/**
 * Raised when request validation fails (422).
 */
class ValidationException extends ApiException
{
    /**
     * Get field-specific validation errors.
     *
     * @return array<string, array<string>>
     */
    public function getFieldErrors(): array
    {
        $errors = [];
        $details = $this->getValidationErrors();

        foreach ($details as $detail) {
            $field = $detail['field'] ?? 'general';
            $message = $detail['message'] ?? 'Invalid value';

            if (!isset($errors[$field])) {
                $errors[$field] = [];
            }
            $errors[$field][] = $message;
        }

        return $errors;
    }
}
