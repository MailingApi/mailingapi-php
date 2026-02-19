<?php

declare(strict_types=1);

namespace MailingAPI\Models;

use Iterator;
use Countable;

/**
 * Represents a paginated API response.
 *
 * @template T
 * @implements Iterator<int, T>
 */
class PaginatedResponse implements Iterator, Countable
{
    private int $position = 0;

    /**
     * @param T[] $data
     */
    public function __construct(
        public readonly array $data,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $totalPages,
        public readonly bool $hasMore,
    ) {
    }

    /**
     * Create from API response.
     *
     * @param callable(array): T $factory
     * @return self<T>
     */
    public static function fromArray(array $response, callable $factory): self
    {
        $data = array_map($factory, $response['data'] ?? []);

        return new self(
            data: $data,
            total: $response['meta']['total'] ?? count($data),
            page: $response['meta']['page'] ?? 1,
            perPage: $response['meta']['per_page'] ?? count($data),
            totalPages: $response['meta']['total_pages'] ?? 1,
            hasMore: $response['meta']['has_more'] ?? false,
        );
    }

    /**
     * Get the first item or null.
     *
     * @return T|null
     */
    public function first(): mixed
    {
        return $this->data[0] ?? null;
    }

    /**
     * Check if results are empty.
     */
    public function isEmpty(): bool
    {
        return empty($this->data);
    }

    // Iterator implementation

    public function current(): mixed
    {
        return $this->data[$this->position];
    }

    public function key(): int
    {
        return $this->position;
    }

    public function next(): void
    {
        ++$this->position;
    }

    public function rewind(): void
    {
        $this->position = 0;
    }

    public function valid(): bool
    {
        return isset($this->data[$this->position]);
    }

    // Countable implementation

    public function count(): int
    {
        return count($this->data);
    }
}
