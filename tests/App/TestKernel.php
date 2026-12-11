<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\App;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Symfony\Command\PollCommand;
use EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle;
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * A minimal application with the bundle, talking to FakeTelegram instead of Telegram.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    private readonly string $id;

    /**
     * @param array<string, mixed> $telegram the bundle configuration; the token and the fake client are added
     */
    public function __construct(private readonly array $telegram = [])
    {
        // a fresh container every time, so that the bundle configures it in each test
        $this->id = bin2hex(random_bytes(8));
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TelegramBotApiClientBundle();
    }

    public function getCacheDir(): string
    {
        return self::cacheRoot() . '/' . $this->id . '/cache';
    }

    public function getLogDir(): string
    {
        return self::cacheRoot() . '/logs';
    }

    /**
     * One folder per test run, removed when it ends (see tests/bootstrap.php).
     */
    public static function cacheRoot(): string
    {
        return sys_get_temp_dir() . '/tbac-symfony/' . getmypid();
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'secret' => 'test', 'http_method_override' => false, 'handle_all_throwables' => true]);
        $container->extension('telegram_bot_api_client', $this->telegram + ['token' => '123456:TEST-token', 'http_client' => FakeTelegram::class]);
        $container->services()->set(FakeTelegram::class)->public();
        $container->services()->set('logger', MemoryLogger::class)->public();

        foreach ([Telegram::class, Bot::class, InitDataValidator::class, UpdateDispatcher::class, WebhookRequestParser::class, LongPolling::class, PollCommand::class] as $service) {
            $container->services()->alias('test.' . $service, $service)->public();
        }

        $container->services()->set(Listener::class)->public()->tag('kernel.event_listener', ['event' => MessageReceived::class]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@TelegramBotApiClientBundle/config/routes.php');
    }
}
