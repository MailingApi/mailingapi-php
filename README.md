# MailingAPI PHP SDK

Official PHP SDK for [MailingAPI](https://mailingapi.com) - Email sending and management.

## Requirements

- PHP 8.1 or higher
- Composer
- ext-json

## Installation

Install via Composer:

```bash
composer require mailingapi/mailingapi-php
```

## Quick Start

```php
<?php

require_once 'vendor/autoload.php';

use MailingAPI\MailingApi;
use MailingAPI\Models\SendMessageRequest;

// Initialize the client
$client = new MailingApi('ob_live_your_api_key');

// Send an email
$result = $client->messages()->send([
    'from' => ['email' => 'sender@yourdomain.com', 'name' => 'Your Company'],
    'to' => [['email' => 'recipient@example.com', 'name' => 'Recipient']],
    'subject' => 'Hello from MailingAPI',
    'html' => '<h1>Welcome!</h1><p>This is a test email.</p>',
    'text' => 'Welcome! This is a test email.',
]);

echo "Message sent with ID: " . $result['id'];
```

## Usage

### Sending Emails

#### Simple Send

```php
$result = $client->messages()->send([
    'from' => ['email' => 'sender@yourdomain.com', 'name' => 'Sender Name'],
    'to' => [
        ['email' => 'recipient@example.com', 'name' => 'Recipient Name']
    ],
    'subject' => 'Your Subject',
    'html' => '<h1>Hello!</h1>',
    'text' => 'Hello!',
]);
```

#### Using the Request Builder

```php
use MailingAPI\Models\SendMessageRequest;
use MailingAPI\Models\Attachment;

$request = (new SendMessageRequest())
    ->from(['email' => 'sender@yourdomain.com', 'name' => 'Company'])
    ->to([['email' => 'user@example.com']])
    ->cc([['email' => 'cc@example.com']])
    ->bcc([['email' => 'bcc@example.com']])
    ->replyTo('support@yourdomain.com')
    ->subject('Order Confirmation')
    ->html('<h1>Thank you for your order!</h1>')
    ->text('Thank you for your order!')
    ->tags(['transactional', 'order-confirmation'])
    ->metadata(['order_id' => '12345'])
    ->addAttachment(Attachment::fromFile('/path/to/invoice.pdf'));

$result = $client->messages()->send($request);
```

#### Using Templates

```php
$request = (new SendMessageRequest())
    ->from('noreply@yourdomain.com')
    ->to([['email' => 'user@example.com']])
    ->template('tpl_welcome_email', [
        'name' => 'John',
        'company' => 'Acme Inc',
    ]);

$result = $client->messages()->send($request);
```

#### Batch Sending

```php
$messages = [
    [
        'from' => ['email' => 'noreply@yourdomain.com'],
        'to' => [['email' => 'user1@example.com']],
        'subject' => 'Newsletter',
        'html' => '<p>Newsletter content</p>',
    ],
    [
        'from' => ['email' => 'noreply@yourdomain.com'],
        'to' => [['email' => 'user2@example.com']],
        'subject' => 'Newsletter',
        'html' => '<p>Newsletter content</p>',
    ],
];

$results = $client->messages()->batch($messages);

foreach ($results as $result) {
    echo "Sent: {$result['id']} - {$result['status']}\n";
}
```

#### Scheduled Sending

```php
$request = (new SendMessageRequest())
    ->from('noreply@yourdomain.com')
    ->to([['email' => 'user@example.com']])
    ->subject('Scheduled Email')
    ->html('<p>This email was scheduled</p>')
    ->scheduledAt(new DateTime('+1 hour'));

$result = $client->messages()->send($request);
```

### Managing Messages

#### List Messages

```php
$messages = $client->messages()->list([
    'page' => 1,
    'per_page' => 25,
    'status' => 'delivered',
    'tag' => 'transactional',
]);

foreach ($messages as $message) {
    echo "{$message->id}: {$message->subject} - {$message->status}\n";
}

// Pagination info
echo "Total: {$messages->total}, Page: {$messages->page}/{$messages->totalPages}\n";
```

#### Get Message Details

```php
$message = $client->messages()->get('msg_123');

echo "Status: {$message->status}\n";
echo "Delivered: " . ($message->isDelivered() ? 'Yes' : 'No') . "\n";
echo "Opened: " . ($message->wasOpened() ? 'Yes' : 'No') . "\n";
```

#### Cancel Scheduled Message

```php
$client->messages()->cancel('msg_123');
```

### Managing Domains

#### List Domains

```php
$domains = $client->domains()->list();

foreach ($domains as $domain) {
    $status = $domain->isReady() ? 'Ready' : 'Pending';
    echo "{$domain->name}: {$status}\n";
}
```

#### Add Domain

```php
$domain = $client->domains()->create('yourdomain.com');

echo "Domain created: {$domain->id}\n";
echo "DNS records to configure:\n";

foreach ($domain->dnsRecords as $record) {
    echo "  {$record['type']} {$record['name']} -> {$record['value']}\n";
}
```

#### Verify Domain

```php
$result = $client->domains()->verify('dom_123');

if ($result['verified']) {
    echo "Domain verified successfully!\n";
} else {
    echo "Verification failed. Please check your DNS records.\n";
}
```

### Managing Templates

#### List Templates

```php
$templates = $client->templates()->list();

foreach ($templates as $template) {
    echo "{$template->id}: {$template->name}\n";
}
```

#### Create Template

```php
$template = $client->templates()->create([
    'name' => 'Welcome Email',
    'subject' => 'Welcome to {{company}}, {{name}}!',
    'html' => '<h1>Welcome, {{name}}!</h1><p>Thanks for joining {{company}}.</p>',
    'text' => 'Welcome, {{name}}! Thanks for joining {{company}}.',
]);

echo "Template created: {$template->id}\n";
```

#### Update Template

```php
$template = $client->templates()->update('tpl_123', [
    'subject' => 'Updated Subject',
]);
```

#### Render Template (Preview)

```php
$rendered = $client->templates()->render('tpl_123', [
    'name' => 'John',
    'company' => 'Acme Inc',
]);

echo $rendered['html'];
```

### Managing Webhooks

#### List Webhooks

```php
$webhooks = $client->webhooks()->list();

foreach ($webhooks as $webhook) {
    $status = $webhook->enabled ? 'Enabled' : 'Disabled';
    echo "{$webhook->url}: {$status}\n";
}
```

#### Create Webhook

```php
use MailingAPI\Resources\Webhooks;

$webhook = $client->webhooks()->create(
    'https://yourapp.com/webhooks/mailingapi',
    [
        Webhooks::EVENT_MESSAGE_DELIVERED,
        Webhooks::EVENT_MESSAGE_BOUNCED,
        Webhooks::EVENT_MESSAGE_OPENED,
        Webhooks::EVENT_MESSAGE_CLICKED,
    ]
);

echo "Webhook created: {$webhook->id}\n";
echo "Secret: {$webhook->secret}\n"; // Store this securely!
```

#### Update Webhook

```php
$webhook = $client->webhooks()->update('wh_123', [
    'events' => [Webhooks::EVENT_MESSAGE_DELIVERED],
]);
```

#### Enable/Disable Webhook

```php
$client->webhooks()->disable('wh_123');
$client->webhooks()->enable('wh_123');
```

#### Verify Webhook Signature

```php
// In your webhook handler
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MAILINGAPI_SIGNATURE'] ?? '';
$secret = 'whsec_your_webhook_secret';

if (!Webhooks::verifySignature($payload, $signature, $secret)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($payload, true);
// Process the event...
```

## Error Handling

The SDK throws specific exceptions for different error types:

```php
use MailingAPI\Exceptions\AuthenticationException;
use MailingAPI\Exceptions\AuthorizationException;
use MailingAPI\Exceptions\ValidationException;
use MailingAPI\Exceptions\RateLimitException;
use MailingAPI\Exceptions\NotFoundException;
use MailingAPI\Exceptions\ServerException;
use MailingAPI\Exceptions\ApiException;

try {
    $client->messages()->send($request);
} catch (AuthenticationException $e) {
    // Invalid API key (401)
    echo "Authentication failed: " . $e->getMessage();
} catch (AuthorizationException $e) {
    // Forbidden (403)
    echo "Access denied: " . $e->getMessage();
} catch (ValidationException $e) {
    // Validation error (422)
    echo "Validation failed: " . $e->getMessage();
    foreach ($e->getFieldErrors() as $field => $errors) {
        echo "  {$field}: " . implode(', ', $errors) . "\n";
    }
} catch (RateLimitException $e) {
    // Rate limit exceeded (429)
    echo "Rate limited. Retry after: " . $e->getRetryAfter() . " seconds";
} catch (NotFoundException $e) {
    // Resource not found (404)
    echo "Not found: " . $e->getMessage();
} catch (ServerException $e) {
    // Server error (5xx)
    echo "Server error: " . $e->getMessage();
} catch (ApiException $e) {
    // Generic API error
    echo "API error ({$e->getStatusCode()}): " . $e->getMessage();
}
```

## Configuration Options

```php
$client = new MailingApi('ob_live_xxx', [
    // Custom base URL (for testing or on-premise)
    'base_url' => 'https://api.mailingapi.com',

    // Request timeout in seconds
    'timeout' => 30.0,
]);
```

## Test Mode

Use test API keys (starting with `ob_test_`) for development:

```php
$client = new MailingApi('ob_test_xxx');

if ($client->isTestMode()) {
    echo "Running in test mode - no emails will be sent\n";
}
```

## Development

### Running Tests

```bash
composer install
composer test
```

### Code Style

```bash
composer cs        # Check code style
composer cs-fix    # Fix code style
```

### Static Analysis

```bash
composer phpstan
```

## License

MIT License. See [LICENSE](LICENSE) for details.

## Support

- Documentation: https://docs.mailingapi.com
- Issues: https://github.com/mailingapi/mailingapi-php/issues
- Email: support@mailingapi.com
