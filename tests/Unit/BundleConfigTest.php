<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\BundleConfig;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BundleConfig::class)]
final class BundleConfigTest extends TestCase
{
    public function testEveryOptionIsRead(): void
    {
        $config = BundleConfig::of(self::config([
            'http_client' => 'psr18.client',
            'base_url' => 'https://bots.example.com',
            'test_environment' => true,
            'allow_local_files' => true,
            'max_attempts' => 3,
            'webhook' => ['secret' => 'the-secret'],
            'long_polling' => ['timeout' => 0, 'allowed_updates' => [2 => 'message', 5 => 'callback_query']],
        ]));

        self::assertSame('123456:TEST-token', $config->token);
        self::assertSame('psr18.client', $config->httpClient);
        self::assertSame('https://bots.example.com', $config->baseUrl);
        self::assertTrue($config->testEnvironment);
        self::assertTrue($config->allowLocalFiles);
        self::assertSame(3, $config->maxAttempts);
        self::assertSame('the-secret', $config->webhookSecret);
        self::assertSame(0, $config->pollingTimeout);
        self::assertSame([UpdateType::Message, UpdateType::CallbackQuery], $config->allowedUpdates);
        self::assertSame(['message', 'callback_query'], $config->allowedUpdateNames());
    }

    public function testTheDefaults(): void
    {
        $config = BundleConfig::of(self::config());

        self::assertNull($config->httpClient);
        self::assertNull($config->baseUrl);
        self::assertFalse($config->testEnvironment);
        self::assertFalse($config->allowLocalFiles);
        self::assertSame(1, $config->maxAttempts);
        self::assertNull($config->webhookSecret);
        self::assertSame(30, $config->pollingTimeout);
        self::assertSame([], $config->allowedUpdates);
    }

    public function testAnEmptyStringIsNoValue(): void
    {
        self::assertNull(BundleConfig::of(self::config(['base_url' => '']))->baseUrl);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'no token' => [['token' => null], 'The bot token is missing.'];
        yield 'no attempts' => [['max_attempts' => 0], 'max_attempts must be at least 1.'];
        yield 'attempts not a number' => [['max_attempts' => '2'], 'max_attempts must be a number.'];
        yield 'negative timeout' => [['long_polling' => ['timeout' => -1, 'allowed_updates' => []]], 'The long polling timeout cannot be negative.'];
        yield 'kinds not a list' => [['long_polling' => ['timeout' => 30, 'allowed_updates' => 'message']], 'allowed_updates must be a list.'];
        yield 'kind not a string' => [['long_polling' => ['timeout' => 30, 'allowed_updates' => [1]]], 'An update kind must be a string.'];
        yield 'kinds missing' => [['long_polling' => ['timeout' => 30]], 'allowed_updates is missing.'];
        yield 'webhook not a section' => [['webhook' => 'secret'], 'webhook must be a section.'];
    }

    /**
     * @param array<string, mixed> $override
     */
    #[DataProvider('invalid')]
    public function testWhatTheTreeWouldRefuseIsRefused(array $override, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        BundleConfig::of(self::config($override));
    }

    /**
     * The configuration as the tree of the bundle hands it over, with defaults filled in.
     *
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private static function config(array $override = []): array
    {
        return $override + [
            'token' => '123456:TEST-token',
            'http_client' => null,
            'base_url' => null,
            'test_environment' => false,
            'allow_local_files' => false,
            'max_attempts' => 1,
            'webhook' => ['secret' => null],
            'long_polling' => ['timeout' => 30, 'allowed_updates' => []],
        ];
    }
}
