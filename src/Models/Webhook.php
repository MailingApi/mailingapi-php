<?php

declare(strict_types=1);

namespace MailingAPI\Models;

/**
 * Represents a webhook configuration.
 */
class Webhook
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        /** @var string[] */
        public readonly array $events,
        public readonly bool $enabled,
        public readonly string $createdAt,
        public readonly ?string $secret = null,
        public readonly ?string $updatedAt = null,
    ) {
    }

    /**
     * Create from API response.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            url: $data['url'],
            events: $data['events'] ?? [],
            enabled: $data['enabled'] ?? true,
            createdAt: $data['created_at'],
            secret: $data['secret'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    /**
     * Check if webhook listens to a specific event.
     */
    public function listensTo(string $event): bool
    {
        return in_array($event, $this->events, true);
    }
}
