<?php

declare(strict_types=1);

namespace MailingAPI\Models;

/**
 * Represents a sent email message.
 */
class Message
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly EmailAddress $from,
        /** @var EmailAddress[] */
        public readonly array $to,
        public readonly ?string $subject,
        public readonly string $createdAt,
        public readonly ?string $sentAt = null,
        public readonly ?string $deliveredAt = null,
        public readonly ?string $openedAt = null,
        public readonly ?string $clickedAt = null,
        public readonly ?string $bouncedAt = null,
        /** @var EmailAddress[] */
        public readonly array $cc = [],
        /** @var EmailAddress[] */
        public readonly array $bcc = [],
        /** @var string[] */
        public readonly array $tags = [],
        /** @var array<string, mixed> */
        public readonly array $metadata = [],
    ) {
    }

    /**
     * Create from API response.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            status: $data['status'],
            from: EmailAddress::from($data['from']),
            to: EmailAddress::fromArray($data['to']),
            subject: $data['subject'] ?? null,
            createdAt: $data['created_at'],
            sentAt: $data['sent_at'] ?? null,
            deliveredAt: $data['delivered_at'] ?? null,
            openedAt: $data['opened_at'] ?? null,
            clickedAt: $data['clicked_at'] ?? null,
            bouncedAt: $data['bounced_at'] ?? null,
            cc: isset($data['cc']) ? EmailAddress::fromArray($data['cc']) : [],
            bcc: isset($data['bcc']) ? EmailAddress::fromArray($data['bcc']) : [],
            tags: $data['tags'] ?? [],
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Check if message was delivered successfully.
     */
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /**
     * Check if message bounced.
     */
    public function isBounced(): bool
    {
        return $this->status === 'bounced';
    }

    /**
     * Check if message was opened.
     */
    public function wasOpened(): bool
    {
        return $this->openedAt !== null;
    }

    /**
     * Check if any link was clicked.
     */
    public function wasClicked(): bool
    {
        return $this->clickedAt !== null;
    }
}
