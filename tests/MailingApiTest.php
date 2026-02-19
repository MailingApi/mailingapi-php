<?php

declare(strict_types=1);

namespace MailingAPI\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Middleware;
use MailingAPI\Exceptions\ApiException;
use MailingAPI\Exceptions\AuthenticationException;
use MailingAPI\Exceptions\RateLimitException;
use MailingAPI\Exceptions\ValidationException;
use MailingAPI\MailingApi;
use MailingAPI\Models\Attachment;
use MailingAPI\Models\Domain;
use MailingAPI\Models\EmailAddress;
use MailingAPI\Models\Message;
use MailingAPI\Models\SendMessageRequest;
use MailingAPI\Models\Template;
use MailingAPI\Models\Webhook;
use MailingAPI\Resources\Webhooks;
use PHPUnit\Framework\TestCase;

class MailingApiTest extends TestCase
{
    private const TEST_API_KEY = 'ob_test_abc123xyz';
    private const LIVE_API_KEY = 'ob_live_abc123xyz';

    public function testConstructorWithValidApiKey(): void
    {
        $client = new MailingApi(self::TEST_API_KEY);
        $this->assertInstanceOf(MailingApi::class, $client);
        $this->assertTrue($client->isTestMode());
        $this->assertFalse($client->isLiveMode());
    }

    public function testConstructorWithLiveApiKey(): void
    {
        $client = new MailingApi(self::LIVE_API_KEY);
        $this->assertFalse($client->isTestMode());
        $this->assertTrue($client->isLiveMode());
    }

    public function testConstructorWithEmptyApiKey(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('API key is required');
        new MailingApi('');
    }

    public function testConstructorWithInvalidApiKeyFormat(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid API key format');
        new MailingApi('invalid_key');
    }

    public function testCustomBaseUrl(): void
    {
        $client = new MailingApi(self::TEST_API_KEY, [
            'base_url' => 'https://custom.api.com',
        ]);

        $this->assertEquals('https://custom.api.com', $client->getBaseUrl());
    }

    public function testResourcesAreAccessible(): void
    {
        $client = new MailingApi(self::TEST_API_KEY);

        $this->assertNotNull($client->messages());
        $this->assertNotNull($client->domains());
        $this->assertNotNull($client->templates());
        $this->assertNotNull($client->webhooks());

        // Magic property access
        $this->assertNotNull($client->messages);
        $this->assertNotNull($client->domains);
        $this->assertNotNull($client->templates);
        $this->assertNotNull($client->webhooks);
    }

    public function testSendMessage(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'id' => 'msg_123',
                'status' => 'queued',
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $result = $client->messages()->send([
            'from' => ['email' => 'sender@example.com', 'name' => 'Sender'],
            'to' => [['email' => 'recipient@example.com']],
            'subject' => 'Test Subject',
            'html' => '<p>Test body</p>',
        ]);

        $this->assertEquals('msg_123', $result['id']);
        $this->assertEquals('queued', $result['status']);
    }

    public function testSendMessageWithRequestObject(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'id' => 'msg_456',
                'status' => 'queued',
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $request = (new SendMessageRequest())
            ->from(['email' => 'sender@example.com', 'name' => 'Sender'])
            ->to([['email' => 'recipient@example.com']])
            ->subject('Test Subject')
            ->html('<p>Test body</p>')
            ->tags(['transactional', 'test']);

        $result = $client->messages()->send($request);

        $this->assertEquals('msg_456', $result['id']);
    }

    public function testBatchSend(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'data' => [
                    ['id' => 'msg_1', 'status' => 'queued'],
                    ['id' => 'msg_2', 'status' => 'queued'],
                ],
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $results = $client->messages()->batch([
            [
                'from' => ['email' => 'sender@example.com'],
                'to' => [['email' => 'user1@example.com']],
                'subject' => 'Message 1',
                'text' => 'Body 1',
            ],
            [
                'from' => ['email' => 'sender@example.com'],
                'to' => [['email' => 'user2@example.com']],
                'subject' => 'Message 2',
                'text' => 'Body 2',
            ],
        ]);

        $this->assertCount(2, $results);
        $this->assertEquals('msg_1', $results[0]['id']);
        $this->assertEquals('msg_2', $results[1]['id']);
    }

    public function testListMessages(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'data' => [
                    [
                        'id' => 'msg_123',
                        'status' => 'delivered',
                        'from' => ['email' => 'sender@example.com'],
                        'to' => [['email' => 'recipient@example.com']],
                        'subject' => 'Test',
                        'created_at' => '2024-01-01T00:00:00Z',
                    ],
                ],
                'meta' => [
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 10,
                    'total_pages' => 1,
                    'has_more' => false,
                ],
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $response = $client->messages()->list(['page' => 1, 'per_page' => 10]);

        $this->assertCount(1, $response);
        $this->assertEquals(1, $response->total);
        $this->assertFalse($response->hasMore);

        $message = $response->first();
        $this->assertInstanceOf(Message::class, $message);
        $this->assertEquals('msg_123', $message->id);
        $this->assertTrue($message->isDelivered());
    }

    public function testListDomains(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'data' => [
                    [
                        'id' => 'dom_123',
                        'name' => 'example.com',
                        'status' => 'active',
                        'verified' => true,
                        'created_at' => '2024-01-01T00:00:00Z',
                    ],
                ],
                'meta' => [
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 10,
                    'total_pages' => 1,
                    'has_more' => false,
                ],
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $response = $client->domains()->list();

        $this->assertCount(1, $response);
        $domain = $response->first();
        $this->assertInstanceOf(Domain::class, $domain);
        $this->assertEquals('example.com', $domain->name);
        $this->assertTrue($domain->isReady());
    }

    public function testCreateDomain(): void
    {
        $mockClient = $this->createMockClient([
            new Response(201, [], json_encode([
                'id' => 'dom_new',
                'name' => 'newdomain.com',
                'status' => 'pending',
                'verified' => false,
                'created_at' => '2024-01-01T00:00:00Z',
                'dns_records' => [
                    ['type' => 'TXT', 'name' => '_mailingapi', 'value' => 'verify=abc'],
                ],
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $domain = $client->domains()->create('newdomain.com');

        $this->assertEquals('dom_new', $domain->id);
        $this->assertEquals('newdomain.com', $domain->name);
        $this->assertFalse($domain->verified);
        $this->assertTrue($domain->needsVerification());
    }

    public function testListTemplates(): void
    {
        $mockClient = $this->createMockClient([
            new Response(200, [], json_encode([
                'data' => [
                    [
                        'id' => 'tpl_123',
                        'name' => 'Welcome Email',
                        'subject' => 'Welcome {{name}}!',
                        'created_at' => '2024-01-01T00:00:00Z',
                    ],
                ],
                'meta' => [
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 10,
                    'total_pages' => 1,
                    'has_more' => false,
                ],
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $response = $client->templates()->list();

        $this->assertCount(1, $response);
        $template = $response->first();
        $this->assertInstanceOf(Template::class, $template);
        $this->assertEquals('Welcome Email', $template->name);
    }

    public function testCreateTemplate(): void
    {
        $mockClient = $this->createMockClient([
            new Response(201, [], json_encode([
                'id' => 'tpl_new',
                'name' => 'Order Confirmation',
                'subject' => 'Order #{{order_id}} Confirmed',
                'html' => '<h1>Thank you!</h1>',
                'created_at' => '2024-01-01T00:00:00Z',
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $template = $client->templates()->create([
            'name' => 'Order Confirmation',
            'subject' => 'Order #{{order_id}} Confirmed',
            'html' => '<h1>Thank you!</h1>',
        ]);

        $this->assertEquals('tpl_new', $template->id);
        $this->assertEquals('Order Confirmation', $template->name);
    }

    public function testCreateWebhook(): void
    {
        $mockClient = $this->createMockClient([
            new Response(201, [], json_encode([
                'id' => 'wh_123',
                'url' => 'https://example.com/webhook',
                'events' => ['message.delivered', 'message.bounced'],
                'enabled' => true,
                'secret' => 'whsec_abc123',
                'created_at' => '2024-01-01T00:00:00Z',
            ])),
        ]);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $webhook = $client->webhooks()->create(
            'https://example.com/webhook',
            [Webhooks::EVENT_MESSAGE_DELIVERED, Webhooks::EVENT_MESSAGE_BOUNCED]
        );

        $this->assertEquals('wh_123', $webhook->id);
        $this->assertTrue($webhook->enabled);
        $this->assertTrue($webhook->listensTo('message.delivered'));
    }

    public function testWebhookSignatureVerification(): void
    {
        $secret = 'whsec_test123';
        $payload = '{"event":"message.delivered","data":{}}';
        $signature = hash_hmac('sha256', $payload, $secret);

        $this->assertTrue(Webhooks::verifySignature($payload, $signature, $secret));
        $this->assertFalse(Webhooks::verifySignature($payload, 'invalid', $secret));
    }

    public function testAuthenticationError(): void
    {
        $mockClient = $this->createMockClient([
            new Response(401, [], json_encode([
                'error' => [
                    'message' => 'Invalid API key',
                    'code' => 'invalid_api_key',
                ],
            ])),
        ], expectErrors: false);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid API key');

        $client->messages()->list();
    }

    public function testValidationError(): void
    {
        $mockClient = $this->createMockClient([
            new Response(422, [], json_encode([
                'error' => [
                    'message' => 'Validation failed',
                    'code' => 'validation_error',
                    'details' => [
                        ['field' => 'to', 'message' => 'At least one recipient is required'],
                    ],
                ],
            ])),
        ], expectErrors: false);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        try {
            $client->messages()->send(['subject' => 'Test']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertEquals('Validation failed', $e->getMessage());
            $errors = $e->getFieldErrors();
            $this->assertArrayHasKey('to', $errors);
        }
    }

    public function testRateLimitError(): void
    {
        $mockClient = $this->createMockClient([
            new Response(429, [], json_encode([
                'error' => [
                    'message' => 'Rate limit exceeded',
                    'code' => 'rate_limit',
                    'retry_after' => 60,
                ],
            ])),
        ], expectErrors: false);

        $client = new MailingApi(self::TEST_API_KEY, ['client' => $mockClient]);

        try {
            $client->messages()->send([
                'from' => ['email' => 'test@example.com'],
                'to' => [['email' => 'recipient@example.com']],
                'subject' => 'Test',
            ]);
            $this->fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertEquals(60, $e->getRetryAfter());
        }
    }

    public function testEmailAddressModel(): void
    {
        // From string
        $addr1 = EmailAddress::from('test@example.com');
        $this->assertEquals('test@example.com', $addr1->email);
        $this->assertNull($addr1->name);

        // From array
        $addr2 = EmailAddress::from(['email' => 'test@example.com', 'name' => 'Test User']);
        $this->assertEquals('test@example.com', $addr2->email);
        $this->assertEquals('Test User', $addr2->name);

        // Serialization
        $json = json_encode($addr2);
        $this->assertEquals('{"email":"test@example.com","name":"Test User"}', $json);
    }

    public function testSendMessageRequestBuilder(): void
    {
        $request = (new SendMessageRequest())
            ->from(['email' => 'sender@example.com', 'name' => 'Sender'])
            ->to([['email' => 'to@example.com']])
            ->cc([['email' => 'cc@example.com']])
            ->bcc([['email' => 'bcc@example.com']])
            ->replyTo('reply@example.com')
            ->subject('Test Subject')
            ->text('Plain text body')
            ->html('<p>HTML body</p>')
            ->tags(['tag1', 'tag2'])
            ->metadata(['key' => 'value'])
            ->headers(['X-Custom' => 'Header']);

        $data = json_decode(json_encode($request), true);

        $this->assertEquals('sender@example.com', $data['from']['email']);
        $this->assertEquals('to@example.com', $data['to'][0]['email']);
        $this->assertEquals('cc@example.com', $data['cc'][0]['email']);
        $this->assertEquals('bcc@example.com', $data['bcc'][0]['email']);
        $this->assertEquals('reply@example.com', $data['reply_to']['email']);
        $this->assertEquals('Test Subject', $data['subject']);
        $this->assertEquals('Plain text body', $data['text']);
        $this->assertEquals('<p>HTML body</p>', $data['html']);
        $this->assertEquals(['tag1', 'tag2'], $data['tags']);
        $this->assertEquals(['key' => 'value'], $data['metadata']);
        $this->assertEquals(['X-Custom' => 'Header'], $data['headers']);
    }

    public function testSendMessageRequestWithTemplate(): void
    {
        $request = (new SendMessageRequest())
            ->from('sender@example.com')
            ->to([['email' => 'to@example.com']])
            ->template('tpl_123', ['name' => 'John', 'order_id' => '12345']);

        $data = json_decode(json_encode($request), true);

        $this->assertEquals('tpl_123', $data['template_id']);
        $this->assertEquals(['name' => 'John', 'order_id' => '12345'], $data['template_variables']);
        $this->assertArrayNotHasKey('subject', $data);
    }

    public function testMessageModel(): void
    {
        $message = Message::fromArray([
            'id' => 'msg_123',
            'status' => 'delivered',
            'from' => ['email' => 'sender@example.com'],
            'to' => [['email' => 'recipient@example.com']],
            'subject' => 'Test Subject',
            'created_at' => '2024-01-01T00:00:00Z',
            'sent_at' => '2024-01-01T00:00:01Z',
            'delivered_at' => '2024-01-01T00:00:02Z',
            'opened_at' => '2024-01-01T00:01:00Z',
        ]);

        $this->assertTrue($message->isDelivered());
        $this->assertFalse($message->isBounced());
        $this->assertTrue($message->wasOpened());
        $this->assertFalse($message->wasClicked());
    }

    public function testDomainModel(): void
    {
        $domain = Domain::fromArray([
            'id' => 'dom_123',
            'name' => 'example.com',
            'status' => 'active',
            'verified' => true,
            'created_at' => '2024-01-01T00:00:00Z',
            'verified_at' => '2024-01-01T01:00:00Z',
        ]);

        $this->assertTrue($domain->isReady());
        $this->assertFalse($domain->needsVerification());
    }

    private function createMockClient(array $responses, bool $expectErrors = true): Client
    {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);

        // Add middleware to throw exceptions on error responses
        if ($expectErrors) {
            $handlerStack->push(Middleware::httpErrors());
        }

        return new Client([
            'handler' => $handlerStack,
            'http_errors' => $expectErrors,
        ]);
    }
}
