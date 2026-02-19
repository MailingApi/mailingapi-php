<?php

declare(strict_types=1);

namespace MailingAPI\Models;

/**
 * Represents a sending domain.
 */
class Domain
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $status,
        public readonly bool $verified,
        public readonly string $createdAt,
        public readonly ?string $verifiedAt = null,
        public readonly ?array $dnsRecords = null,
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
            status: $data['status'],
            verified: $data['verified'] ?? false,
            createdAt: $data['created_at'],
            verifiedAt: $data['verified_at'] ?? null,
            dnsRecords: $data['dns_records'] ?? null,
        );
    }

    /**
     * Check if domain is ready for sending.
     */
    public function isReady(): bool
    {
        return $this->verified && $this->status === 'active';
    }

    /**
     * Check if domain needs verification.
     */
    public function needsVerification(): bool
    {
        return !$this->verified;
    }
}
