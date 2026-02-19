<?php

declare(strict_types=1);

namespace MailingAPI\Models;

/**
 * Represents an email template.
 */
class Template
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ?string $subject = null,
        public readonly ?string $text = null,
        public readonly ?string $html = null,
        public readonly string $createdAt = '',
        public readonly ?string $updatedAt = null,
        /** @var array<string, mixed> */
        public readonly array $variables = [],
    ) {
    }

    /**
     * Create from API response.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            subject: $data['subject'] ?? null,
            text: $data['text'] ?? null,
            html: $data['html'] ?? null,
            createdAt: $data['created_at'] ?? '',
            updatedAt: $data['updated_at'] ?? null,
            variables: $data['variables'] ?? [],
        );
    }
}
