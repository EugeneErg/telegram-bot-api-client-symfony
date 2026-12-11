# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-12-11

First release. Before 1.0 a minor release may rename configuration keys or commands; each such change is listed here with what to do.

### Added

- `TelegramBotApiClientBundle`: `Telegram`, `Bot`, `InitDataValidator`, `UpdateDispatcher`, `WebhookRequestParser` and `LongPolling` as services, configured under `telegram_bot_api_client` (token, PSR-18 client service, self-hosted server, test environment, local files, attempts, webhook secret, long polling timeout and update kinds).
- Updates dispatched through the Symfony event dispatcher, one event class per kind of update.
- The webhook route `POST /telegram/webhook` (`config/routes.php`): 403 without the secret token, 400 for a body that is not an update, 200 once the listeners are done.
- Commands `telegram:poll` (`--limit`, `--stop-on-error`, stops on SIGINT and SIGTERM), `telegram:webhook:set`, `telegram:webhook:delete` and `telegram:webhook:info`.

[Unreleased]: https://github.com/EugeneErg/telegram-bot-api-client-symfony/compare/0.1.0...HEAD
[0.1.0]: https://github.com/EugeneErg/telegram-bot-api-client-symfony/releases/tag/0.1.0
