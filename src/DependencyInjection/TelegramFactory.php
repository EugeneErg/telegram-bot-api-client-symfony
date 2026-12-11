<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection;

use EugeneErg\TelegramBotApiClient\Telegram;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Creates the client from the bundle configuration, leaving out what is not configured.
 *
 * @internal
 */
final class TelegramFactory
{
    /**
     * @param int<1, max> $maxAttempts
     */
    public static function create(
        string $token,
        ?ClientInterface $httpClient,
        ?LoggerInterface $logger,
        ?string $baseUrl,
        bool $testEnvironment,
        bool $allowLocalFiles,
        int $maxAttempts,
    ): Telegram {
        return $baseUrl === null
            ? Telegram::create($token, $httpClient, logger: $logger ?? new NullLogger(), testEnvironment: $testEnvironment, allowLocalFiles: $allowLocalFiles, maxAttempts: $maxAttempts)
            : Telegram::create($token, $httpClient, logger: $logger ?? new NullLogger(), baseUrl: $baseUrl, testEnvironment: $testEnvironment, allowLocalFiles: $allowLocalFiles, maxAttempts: $maxAttempts);
    }
}
