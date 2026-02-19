<?php

declare(strict_types=1);

namespace MailingAPI\Models;

use JsonSerializable;

/**
 * Represents an email address with optional name.
 */
class EmailAddress implements JsonSerializable
{
    public function __construct(
        public readonly string $email,
        public readonly ?string $name = null,
    ) {
    }

    /**
     * Create from string email or array with email/name.
     */
    public static function from(string|array|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value)) {
            return new self($value);
        }

        return new self(
            email: $value['email'],
            name: $value['name'] ?? null,
        );
    }

    /**
     * Create multiple addresses from array.
     *
     * @param array<string|array|self> $values
     * @return self[]
     */
    public static function fromArray(array $values): array
    {
        return array_map(fn($v) => self::from($v), $values);
    }

    public function jsonSerialize(): array
    {
        $data = ['email' => $this->email];

        if ($this->name !== null) {
            $data['name'] = $this->name;
        }

        return $data;
    }
}
