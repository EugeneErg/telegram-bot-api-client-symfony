# eugeneerg/telegram-bot-api-client-symfony

Интеграция [eugeneerg/telegram-bot-api-client](https://github.com/EugeneErg/TelegramBotApiClient), полностью типизированного клиента Telegram Bot API, с [Symfony](https://symfony.com): бот как сервис, обновления как события Symfony, маршрут для вебхука и консольные команды.

[English version](README.md) · [Документация](https://eugeneerg.github.io/telegram-bot-api-client-docs/)

## Установка

```bash
composer require eugeneerg/telegram-bot-api-client-symfony
```

PHP 8.2+, Symfony 6.4, 7 или 8. Без Symfony Flex добавьте бандл в `config/bundles.php`:

```php
EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle::class => ['all' => true],
```

## Настройка

```yaml
# config/packages/telegram_bot_api_client.yaml
telegram_bot_api_client:
    token: '%env(TELEGRAM_BOT_TOKEN)%'
    webhook:
        secret: '%env(TELEGRAM_WEBHOOK_SECRET)%'   # проверяется в каждом запросе вебхука
    long_polling:
        timeout: 30                                 # сколько секунд Telegram держит getUpdates открытым
        allowed_updates: [message, callback_query]  # пусто — все, кроме нескольких, как решит Telegram
```

Остальное необязательно:

| Параметр | По умолчанию | |
|---|---|---|
| `http_client` | cURL-клиент библиотеки | id сервиса PSR-18, например `psr18.http_client` для Symfony HttpClient |
| `base_url` | `https://api.telegram.org` | свой сервер Bot API |
| `test_environment` | `false` | тестовая среда Telegram |
| `allow_local_files` | `false` | отправка файлов по абсолютному пути (свой сервер, запущенный с `--local`) |
| `max_attempts` | `1` | попытки для запросов, которые безопасно повторить |

Логгер — сервис `logger` приложения.

## Отправка

`Bot`, `Telegram` и `InitDataValidator` — сервисы; внедряйте их:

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

## Получение

Каждое обновление проходит через диспетчер событий Symfony как событие своего класса, так что слушатель получает ровно те обновления, которые назвал:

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

Обновления приходят одним из двух способов.

**Вебхук.** Подключите маршрут и сообщите Telegram адрес:

```yaml
# config/routes/telegram.yaml
telegram:
    resource: '@TelegramBotApiClientBundle/config/routes.php'
```

```bash
bin/console telegram:webhook:set https://example.com/telegram/webhook
```

`POST /telegram/webhook` отвечает 403 на запрос без настроенного секретного токена, 400 на тело, которое не обновление, и 200, когда слушатели отработали. Упавший слушатель роняет запрос, и Telegram позже пришлёт обновление снова.

**Long polling** — без публичного адреса, например при разработке:

```bash
bin/console telegram:poll
```

Упавший слушатель пишется в лог, и опрос продолжается; с `--stop-on-error` команда останавливается, и обновление придёт снова при следующем запуске. `--limit=1000` останавливает после стольких обновлений, чтобы супервизор перезапустил воркер. SIGINT и SIGTERM останавливают её после обновления, которое обрабатывается (с расширением pcntl).

Telegram держит один способ за раз: `telegram:webhook:delete` возвращает к long polling, `telegram:webhook:info` показывает, какой используется, и последнюю ошибку доставки.

## Тесты

`FakeTelegram` из библиотеки — клиент PSR-18, который отвечает как Telegram. Направьте на него бандл в тестовой среде:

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
// ... запустить проверяемый код
self::assertSame('Hello!', $fake->lastCall('sendMessage')->parameter('text'));
```

## Версии

[Семантическое версионирование](https://semver.org/lang/ru/). До 1.0 минорный релиз может переименовать параметры настройки или команды, с шагами перехода в [CHANGELOG](CHANGELOG.md); патч-релиз никогда ничего не ломает.

## Лицензия

MIT
