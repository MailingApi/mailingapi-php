<?php

declare(strict_types=1);

namespace MailingAPI\Models;

use JsonSerializable;

/**
 * Represents an email attachment.
 */
class Attachment implements JsonSerializable
{
    public function __construct(
        public readonly string $filename,
        public readonly string $content,
        public readonly ?string $contentType = null,
        public readonly ?string $contentId = null,
    ) {
    }

    /**
     * Create attachment from file path.
     */
    public static function fromFile(string $path, ?string $filename = null, ?string $contentType = null): self
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException("Cannot read file: {$path}");
        }

        return new self(
            filename: $filename ?? basename($path),
            content: base64_encode($content),
            contentType: $contentType ?? mime_content_type($path) ?: 'application/octet-stream',
        );
    }

    /**
     * Create inline attachment (for embedding in HTML).
     */
    public static function inline(
        string $filename,
        string $content,
        string $contentId,
        ?string $contentType = null
    ): self {
        return new self(
            filename: $filename,
            content: $content,
            contentType: $contentType,
            contentId: $contentId,
        );
    }

    public function jsonSerialize(): array
    {
        $data = [
            'filename' => $this->filename,
            'content' => $this->content,
        ];

        if ($this->contentType !== null) {
            $data['content_type'] = $this->contentType;
        }

        if ($this->contentId !== null) {
            $data['content_id'] = $this->contentId;
        }

        return $data;
    }
}
