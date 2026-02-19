<?php

declare(strict_types=1);

namespace MailingAPI\Models;

use JsonSerializable;

/**
 * Request object for sending an email message.
 */
class SendMessageRequest implements JsonSerializable
{
    /** @var EmailAddress[] */
    private array $to = [];

    /** @var EmailAddress[] */
    private array $cc = [];

    /** @var EmailAddress[] */
    private array $bcc = [];

    /** @var Attachment[] */
    private array $attachments = [];

    /** @var array<string, string> */
    private array $headers = [];

    /** @var array<string, mixed> */
    private array $metadata = [];

    /** @var array<string, mixed> */
    private array $templateVariables = [];

    private ?EmailAddress $from = null;
    private ?EmailAddress $replyTo = null;
    private ?string $subject = null;
    private ?string $text = null;
    private ?string $html = null;
    private ?string $templateId = null;
    private ?array $tags = null;
    private ?string $scheduledAt = null;

    /**
     * Set the sender address.
     */
    public function from(string|array|EmailAddress $from): self
    {
        $this->from = EmailAddress::from($from);
        return $this;
    }

    /**
     * Set recipients.
     *
     * @param array<string|array|EmailAddress> $to
     */
    public function to(array $to): self
    {
        $this->to = EmailAddress::fromArray($to);
        return $this;
    }

    /**
     * Add a single recipient.
     */
    public function addTo(string|array|EmailAddress $to): self
    {
        $this->to[] = EmailAddress::from($to);
        return $this;
    }

    /**
     * Set CC recipients.
     *
     * @param array<string|array|EmailAddress> $cc
     */
    public function cc(array $cc): self
    {
        $this->cc = EmailAddress::fromArray($cc);
        return $this;
    }

    /**
     * Set BCC recipients.
     *
     * @param array<string|array|EmailAddress> $bcc
     */
    public function bcc(array $bcc): self
    {
        $this->bcc = EmailAddress::fromArray($bcc);
        return $this;
    }

    /**
     * Set the reply-to address.
     */
    public function replyTo(string|array|EmailAddress $replyTo): self
    {
        $this->replyTo = EmailAddress::from($replyTo);
        return $this;
    }

    /**
     * Set the email subject.
     */
    public function subject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }

    /**
     * Set the plain text body.
     */
    public function text(string $text): self
    {
        $this->text = $text;
        return $this;
    }

    /**
     * Set the HTML body.
     */
    public function html(string $html): self
    {
        $this->html = $html;
        return $this;
    }

    /**
     * Use a template instead of subject/text/html.
     *
     * @param array<string, mixed> $variables
     */
    public function template(string $templateId, array $variables = []): self
    {
        $this->templateId = $templateId;
        $this->templateVariables = $variables;
        return $this;
    }

    /**
     * Add attachments.
     *
     * @param Attachment[] $attachments
     */
    public function attachments(array $attachments): self
    {
        $this->attachments = $attachments;
        return $this;
    }

    /**
     * Add a single attachment.
     */
    public function addAttachment(Attachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    /**
     * Set custom headers.
     *
     * @param array<string, string> $headers
     */
    public function headers(array $headers): self
    {
        $this->headers = $headers;
        return $this;
    }

    /**
     * Set message tags for tracking.
     *
     * @param string[] $tags
     */
    public function tags(array $tags): self
    {
        $this->tags = $tags;
        return $this;
    }

    /**
     * Set custom metadata.
     *
     * @param array<string, mixed> $metadata
     */
    public function metadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    /**
     * Schedule message for future delivery.
     */
    public function scheduledAt(string|\DateTimeInterface $scheduledAt): self
    {
        if ($scheduledAt instanceof \DateTimeInterface) {
            $this->scheduledAt = $scheduledAt->format(\DateTimeInterface::ATOM);
        } else {
            $this->scheduledAt = $scheduledAt;
        }
        return $this;
    }

    public function jsonSerialize(): array
    {
        $data = [];

        if ($this->from !== null) {
            $data['from'] = $this->from;
        }

        if (!empty($this->to)) {
            $data['to'] = $this->to;
        }

        if (!empty($this->cc)) {
            $data['cc'] = $this->cc;
        }

        if (!empty($this->bcc)) {
            $data['bcc'] = $this->bcc;
        }

        if ($this->replyTo !== null) {
            $data['reply_to'] = $this->replyTo;
        }

        if ($this->subject !== null) {
            $data['subject'] = $this->subject;
        }

        if ($this->text !== null) {
            $data['text'] = $this->text;
        }

        if ($this->html !== null) {
            $data['html'] = $this->html;
        }

        if ($this->templateId !== null) {
            $data['template_id'] = $this->templateId;
            if (!empty($this->templateVariables)) {
                $data['template_variables'] = $this->templateVariables;
            }
        }

        if (!empty($this->attachments)) {
            $data['attachments'] = $this->attachments;
        }

        if (!empty($this->headers)) {
            $data['headers'] = $this->headers;
        }

        if (!empty($this->tags)) {
            $data['tags'] = $this->tags;
        }

        if (!empty($this->metadata)) {
            $data['metadata'] = $this->metadata;
        }

        if ($this->scheduledAt !== null) {
            $data['scheduled_at'] = $this->scheduledAt;
        }

        return $data;
    }
}
