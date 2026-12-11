<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\BundleConfig;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle;
use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\MemoryLogger;
use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\RecordingClient;
use EugeneErg\TelegramBotApiClient\Telegram;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

#[CoversClass(TelegramBotApiClientBundle::class)]
#[UsesClass(BundleConfig::class)]
#[CoversClass(TelegramFactory::class)]
final class ServicesTest extends BundleTestCase
{
    public function testTheClientAndItsPartsAreServices(): void
    {
        $this->boot();

        $this->service(Telegram::class);
        $this->service(Bot::class);
        $this->service(InitDataValidator::class);
        $this->service(UpdateDispatcher::class);
        $this->service(WebhookRequestParser::class);
        $this->service(LongPolling::class);
    }

    public function testTheBotTalksThroughTheConfiguredClient(): void
    {
        $this->boot();

        $this->service(Bot::class)->me();

        self::assertCount(1, $this->fake()->calls('getMe'));
    }

    public function testTheFactoryPassesTheOptionsOn(): void
    {
        $client = new RecordingClient();
        $telegram = TelegramFactory::create('123456:TEST-token', $client, null, 'https://bots.example.com', true, false, 1);

        try {
            $telegram->bot()->me();
        } catch (TelegramExceptionInterface) {
            // the recorder answers nothing useful; only the request matters
        }

        self::assertSame('https://bots.example.com/bot123456:TEST-token/test/getMe', (string) $client->lastRequest?->getUri());
    }

    public function testTheFactoryLogsToTheGivenLogger(): void
    {
        foreach ([null, 'https://bots.example.com'] as $baseUrl) {
            $logger = new MemoryLogger();
            $telegram = TelegramFactory::create('123456:TEST-token', new RecordingClient(), $logger, $baseUrl, false, false, 1);

            try {
                $telegram->bot()->me();
            } catch (TelegramExceptionInterface) {
                // the failure is what gets logged
            }

            self::assertNotSame([], $logger->records);
        }
    }

    public function testRequestsAreNotRepeatedByDefault(): void
    {
        $this->boot();
        $this->fake()->willFail('getMe', 500, 'Internal Server Error');

        try {
            $this->service(Bot::class)->me();
            self::fail('The failure was repeated away.');
        } catch (TelegramExceptionInterface) {
            self::assertCount(1, $this->fake()->calls('getMe'));
        }
    }

    public function testOneAttemptAndNoWaitAreAllowed(): void
    {
        $this->boot(['max_attempts' => 1, 'long_polling' => ['timeout' => 0]]);

        $this->fake()->willReturn('getUpdates', [['update_id' => 1, 'message' => ['text' => 'hi']]]);

        $this->service(LongPolling::class)->listen()->current();

        self::assertSame(0, $this->fake()->lastCall('getUpdates')->parameter('timeout'));
    }

    public function testAWaitCannotBeNegative(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['long_polling' => ['timeout' => -1]]);
    }

    public function testTheFactoryUsesTheOfficialServerByDefault(): void
    {
        $client = new RecordingClient();
        $telegram = TelegramFactory::create('123456:TEST-token', $client, null, null, false, false, 1);

        try {
            $telegram->bot()->me();
        } catch (TelegramExceptionInterface) {
            // the recorder answers nothing useful; only the request matters
        }

        self::assertSame('https://api.telegram.org/bot123456:TEST-token/getMe', (string) $client->lastRequest?->getUri());
    }

    public function testTheTokenIsRequired(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['token' => '']);
    }

    public function testUnknownUpdateKindsAreRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['long_polling' => ['allowed_updates' => ['telepathy']]]);
    }

    public function testAttemptsStartAtOne(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->boot(['max_attempts' => 0]);
    }
}
