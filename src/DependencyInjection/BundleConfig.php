<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection;

use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use InvalidArgumentException;

/**
 * The processed bundle configuration, typed.
 *
 * @internal
 */
final readonly class BundleConfig
{
    /**
     * @param int<1, max> $maxAttempts
     * @param int<0, max> $pollingTimeout
     * @param list<UpdateType> $allowedUpdates
     */
    private function __construct(
        public string $token,
        public ?string $httpClient,
        public ?string $baseUrl,
        public bool $testEnvironment,
        public bool $allowLocalFiles,
        public int $maxAttempts,
        public ?string $webhookSecret,
        public int $pollingTimeout,
        public array $allowedUpdates,
    ) {}

    /**
     * @param array<array-key, mixed> $config as the tree of the bundle has processed it
     */
    public static function of(array $config): self
    {
        $webhook = self::section($config, 'webhook');
        $polling = self::section($config, 'long_polling');
        $maxAttempts = self::int($config, 'max_attempts');
        $timeout = self::int($polling, 'timeout');
        $allowed = self::value($polling, 'allowed_updates');

        return new self(
            self::string($config, 'token') ?? throw new InvalidArgumentException('The bot token is missing.'),
            self::string($config, 'http_client'),
            self::string($config, 'base_url'),
            self::value($config, 'test_environment') === true,
            self::value($config, 'allow_local_files') === true,
            $maxAttempts >= 1 ? $maxAttempts : throw new InvalidArgumentException('max_attempts must be at least 1.'),
            self::string($webhook, 'secret'),
            $timeout >= 0 ? $timeout : throw new InvalidArgumentException('The long polling timeout cannot be negative.'),
            array_values(array_map(
                static fn(mixed $type): UpdateType => UpdateType::from(\is_string($type) ? $type : throw new InvalidArgumentException('An update kind must be a string.')),
                \is_array($allowed) ? $allowed : throw new InvalidArgumentException('allowed_updates must be a list.'),
            )),
        );
    }

    /**
     * @return list<string>
     */
    public function allowedUpdateNames(): array
    {
        return array_map(static fn(UpdateType $type): string => $type->value, $this->allowedUpdates);
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @return array<array-key, mixed>
     */
    private static function section(array $config, string $key): array
    {
        $section = self::value($config, $key);

        return \is_array($section) ? $section : throw new InvalidArgumentException(sprintf('%s must be a section.', $key));
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private static function string(array $config, string $key): ?string
    {
        $value = self::value($config, $key);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private static function int(array $config, string $key): int
    {
        $value = self::value($config, $key);

        return \is_int($value) ? $value : throw new InvalidArgumentException(sprintf('%s must be a number.', $key));
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private static function value(array $config, string $key): mixed
    {
        return \array_key_exists($key, $config) ? $config[$key] : throw new InvalidArgumentException(sprintf('%s is missing.', $key));
    }
}
