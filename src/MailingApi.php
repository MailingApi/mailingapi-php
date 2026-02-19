<?php

declare(strict_types=1);

namespace MailingAPI;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use MailingAPI\Exceptions\AuthenticationException;
use MailingAPI\Resources\Domains;
use MailingAPI\Resources\Messages;
use MailingAPI\Resources\Templates;
use MailingAPI\Resources\Webhooks;
use Psr\Http\Message\RequestInterface;

/**
 * MailingAPI PHP SDK
 *
 * Official PHP client for the MailingAPI email service.
 *
 * @property-read Messages $messages Messages resource
 * @property-read Domains $domains Domains resource
 * @property-read Templates $templates Templates resource
 * @property-read Webhooks $webhooks Webhooks resource
 */
class MailingApi
{
    public const VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.mailingapi.com';

    private ClientInterface $client;
    private string $apiKey;
    private string $baseUrl;

    private ?Messages $messages = null;
    private ?Domains $domains = null;
    private ?Templates $templates = null;
    private ?Webhooks $webhooks = null;

    /**
     * Create a new MailingAPI client.
     *
     * @param string $apiKey API key (format: ob_live_xxx or ob_test_xxx)
     * @param array{
     *     base_url?: string,
     *     timeout?: float,
     *     client?: ClientInterface
     * } $options Configuration options
     * @throws AuthenticationException If API key is invalid
     */
    public function __construct(string $apiKey, array $options = [])
    {
        $this->validateApiKey($apiKey);
        $this->apiKey = $apiKey;
        $this->baseUrl = $options['base_url'] ?? self::DEFAULT_BASE_URL;

        if (isset($options['client'])) {
            $this->client = $options['client'];
        } else {
            $this->client = $this->createClient($options);
        }
    }

    /**
     * Get the Messages resource.
     */
    public function messages(): Messages
    {
        if ($this->messages === null) {
            $this->messages = new Messages($this->client);
        }
        return $this->messages;
    }

    /**
     * Get the Domains resource.
     */
    public function domains(): Domains
    {
        if ($this->domains === null) {
            $this->domains = new Domains($this->client);
        }
        return $this->domains;
    }

    /**
     * Get the Templates resource.
     */
    public function templates(): Templates
    {
        if ($this->templates === null) {
            $this->templates = new Templates($this->client);
        }
        return $this->templates;
    }

    /**
     * Get the Webhooks resource.
     */
    public function webhooks(): Webhooks
    {
        if ($this->webhooks === null) {
            $this->webhooks = new Webhooks($this->client);
        }
        return $this->webhooks;
    }

    /**
     * Magic getter for resources.
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'messages' => $this->messages(),
            'domains' => $this->domains(),
            'templates' => $this->templates(),
            'webhooks' => $this->webhooks(),
            default => throw new \InvalidArgumentException("Unknown resource: {$name}"),
        };
    }

    /**
     * Check if using a test API key.
     */
    public function isTestMode(): bool
    {
        return str_starts_with($this->apiKey, 'ob_test_');
    }

    /**
     * Check if using a live API key.
     */
    public function isLiveMode(): bool
    {
        return str_starts_with($this->apiKey, 'ob_live_');
    }

    /**
     * Get the configured base URL.
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Validate API key format.
     *
     * @throws AuthenticationException
     */
    private function validateApiKey(string $apiKey): void
    {
        if (empty($apiKey)) {
            throw new AuthenticationException('API key is required');
        }

        if (!preg_match('/^ob_(live|test)_[a-zA-Z0-9]+$/', $apiKey)) {
            throw new AuthenticationException(
                'Invalid API key format. Expected format: ob_live_xxx or ob_test_xxx'
            );
        }
    }

    /**
     * Create configured HTTP client.
     *
     * @param array{timeout?: float} $options
     */
    private function createClient(array $options): ClientInterface
    {
        $stack = HandlerStack::create();

        // Add authorization header to all requests
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
            return $request
                ->withHeader('Authorization', "Bearer {$this->apiKey}")
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Accept', 'application/json')
                ->withHeader('User-Agent', 'mailingapi-php/' . self::VERSION);
        }));

        return new Client([
            'base_uri' => $this->baseUrl,
            'handler' => $stack,
            'timeout' => $options['timeout'] ?? 30.0,
            'http_errors' => true,
        ]);
    }
}
