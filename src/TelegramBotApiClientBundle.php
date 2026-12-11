<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Symfony\Command\DeleteWebhookCommand;
use EugeneErg\TelegramBotApiClient\Symfony\Command\PollCommand;
use EugeneErg\TelegramBotApiClient\Symfony\Command\SetWebhookCommand;
use EugeneErg\TelegramBotApiClient\Symfony\Command\WebhookInfoCommand;
use EugeneErg\TelegramBotApiClient\Symfony\Controller\WebhookController;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\BundleConfig;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Telegram;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Wires the Telegram Bot API client into Symfony: the client and the bot as services, updates as Symfony events,
 * a webhook controller and console commands for long polling and the webhook.
 */
final class TelegramBotApiClientBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('token')
                    ->info('The bot token from @BotFather; keep it in an environment variable.')
                    ->isRequired()
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('http_client')
                    ->info('Service id of a PSR-18 client, e.g. psr18.http_client; by default the cURL client of the library, or one found by discovery without ext-curl.')
                    ->defaultNull()
                ->end()
                ->scalarNode('base_url')
                    ->info('A self-hosted Bot API server, if any.')
                    ->defaultNull()
                ->end()
                ->booleanNode('test_environment')->defaultFalse()->end()
                ->booleanNode('allow_local_files')
                    ->info('Read files by absolute path (a self-hosted server started with --local).')
                    ->defaultFalse()
                ->end()
                ->integerNode('max_attempts')
                    ->info('Attempts for requests that are safe to repeat; 1 never repeats.')
                    ->min(1)
                    ->defaultValue(1)
                ->end()
                ->arrayNode('webhook')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('secret')
                            ->info('The secret token Telegram sends with every webhook request; requests without it are refused.')
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('long_polling')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('timeout')
                            ->info('Seconds Telegram holds a getUpdates request open; the HTTP client must wait longer.')
                            ->min(0)
                            ->defaultValue(30)
                        ->end()
                        ->arrayNode('allowed_updates')
                            ->info('Update kinds to receive, e.g. [message, callback_query]; all but a few by default.')
                            ->enumPrototype()->values(array_map(static fn(UpdateType $type): string => $type->value, UpdateType::cases()))->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $config = BundleConfig::of($config);
        $services = $container->services();

        $services->set(Telegram::class)
            ->factory([TelegramFactory::class, 'create'])
            ->args([
                $config->token,
                $config->httpClient === null ? null : service($config->httpClient),
                service('logger')->nullOnInvalid(),
                $config->baseUrl,
                $config->testEnvironment,
                $config->allowLocalFiles,
                $config->maxAttempts,
            ]);

        $services->set(Bot::class)->factory([service(Telegram::class), 'bot']);
        $services->set(InitDataValidator::class)->factory([service(Telegram::class), 'initDataValidator']);
        $services->set(UpdateDispatcher::class)->args([service('event_dispatcher')]);

        $services->set(WebhookRequestParser::class)
            ->factory([service(Telegram::class), 'webhookParser'])
            ->args([$config->webhookSecret === null ? null : inline_service(WebhookSecret::class)->args([$config->webhookSecret])]);

        $services->set(LongPolling::class)
            ->factory([service(Telegram::class), 'longPolling'])
            ->args([
                inline_service(Duration::class)->factory([Duration::class, 'seconds'])->args([$config->pollingTimeout]),
                $config->allowedUpdates,
            ]);

        $services->set(WebhookController::class)
            ->args([service(WebhookRequestParser::class), service(UpdateDispatcher::class)])
            ->public()
            ->tag('controller.service_arguments');

        $services->set(PollCommand::class)
            ->args([service(LongPolling::class), service(UpdateDispatcher::class), service('logger')->nullOnInvalid()])
            ->tag('console.command');
        $services->set(SetWebhookCommand::class)
            ->args([service(Bot::class), $config->webhookSecret, $config->allowedUpdateNames()])
            ->tag('console.command');
        $services->set(DeleteWebhookCommand::class)->args([service(Bot::class)])->tag('console.command');
        $services->set(WebhookInfoCommand::class)->args([service(Bot::class)])->tag('console.command');
    }
}
