# eugeneerg/telegram-bot-api-client-symfony

[Symfony](https://symfony.com) integration for [eugeneerg/telegram-bot-api-client](https://github.com/EugeneErg/TelegramBotApiClient), the fully typed Telegram Bot API client: the bot as a service, updates as Symfony events, a webhook route and console commands.

[Русская версия](README.ru.md) · [Documentation](https://eugeneerg.github.io/telegram-bot-api-client-docs/)

## Installation

```bash
composer require eugeneerg/telegram-bot-api-client-symfony
```

PHP 8.2+, Symfony 6.4, 7 or 8. Without Symfony Flex, add the bundle to `config/bundles.php`:

```php
EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle::class => ['all' => true],
```

## Configuration

```yaml
# config/packages/telegram_bot_api_client.yaml
telegram_bot_api_client:
    token: '%env(TELEGRAM_BOT_TOKEN)%'
    webhook:
        secret: '%env(TELEGRAM_WEBHOOK_SECRET)%'   # checked on every webhook request
    long_polling:
        timeout: 30                                 # seconds Telegram holds getUpdates open
        allowed_updates: [message, callback_query]  # empty: all but a few, as Telegram decides
```

Everything else is optional:

| Option | Default | |
|---|---|---|
| `http_client` | the cURL client of the library | a PSR-18 service id, e.g. `psr18.http_client` for Symfony HttpClient |
| `base_url` | `https://api.telegram.org` | a self-hosted Bot API server |
| `test_environment` | `false` | the Telegram test environment |
| `allow_local_files` | `false` | send files by absolute path (a self-hosted server started with `--local`) |
| `max_attempts` | `1` | attempts for requests that are safe to repeat |

The logger is the application's `logger` service.

## Sending

`Bot`, `Telegram` and `InitDataValidator` are services; inject them:

```php
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;

final class Notifier
{
    public function __construct(private readonly Bot $bot) {}

    public function notify(int $chatId, string $text): void
    {
        $this->bot->send(TextMessage::plain($text), to: $chatId);
    }
}
```

## Receiving

Each update is dispatched through the Symfony event dispatcher as an event of its own class, so a listener takes exactly the updates it names:

```php
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class Greeter
{
    public function __construct(private readonly Bot $bot) {}

    public function __invoke(MessageReceived $event): void
    {
        $this->bot->reply($event->message, TextMessage::plain('Hello!'));
    }
}
```

The updates come in one of two ways.

**Webhook.** Import the route and tell Telegram the URL:

```yaml
# config/routes/telegram.yaml
telegram:
    resource: '@TelegramBotApiClientBundle/config/routes.php'
```

```bash
bin/console telegram:webhook:set https://example.com/telegram/webhook
```

`POST /telegram/webhook` answers 403 to a request without the configured secret token, 400 to a body that is not an update, and 200 once the listeners are done. A failing listener fails the request, and Telegram sends the update again later.

**Long polling**, without a public URL, e.g. in development:

```bash
bin/console telegram:poll
```

A failing listener is logged and polling goes on; `--stop-on-error` stops instead, and the update comes again on the next start. `--limit=1000` stops after that many updates, for a supervisor to restart the worker. SIGINT and SIGTERM stop it after the update being handled (with the pcntl extension).

Telegram keeps one way at a time: `telegram:webhook:delete` goes back to long polling, `telegram:webhook:info` shows which is in use and the last delivery error.

## Testing

`FakeTelegram` from the library is a PSR-18 client that answers as Telegram would. Point the bundle at it in the test environment:

```yaml
# config/packages/test/telegram_bot_api_client.yaml
telegram_bot_api_client:
    http_client: EugeneErg\TelegramBotApiClient\Testing\FakeTelegram

services:
    EugeneErg\TelegramBotApiClient\Testing\FakeTelegram:
        public: true
```

```php
$fake = static::getContainer()->get(FakeTelegram::class);
// ... run the code under test
self::assertSame('Hello!', $fake->lastCall('sendMessage')->parameter('text'));
```

## Versioning

[Semantic Versioning](https://semver.org/). Before 1.0 a minor release may rename configuration keys or commands, with the steps in the [changelog](CHANGELOG.md); a patch release never breaks anything.

## License

MIT
