<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\Listener;
use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\MemoryLogger;
use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\TestKernel;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;

abstract class BundleTestCase extends TestCase
{
    private ?TestKernel $kernel = null;
    private mixed $errorHandler = null;
    private mixed $exceptionHandler = null;

    protected function setUp(): void
    {
        $this->errorHandler = self::currentErrorHandler();
        $this->exceptionHandler = self::currentExceptionHandler();
    }

    protected function tearDown(): void
    {
        // the cache stays until the run ends: a compiled container loads its lazy parts from it
        $this->kernel?->shutdown();

        // FrameworkBundle registers its error handler on boot; older Symfony versions leave it in place
        for ($i = 0; $i < 10 && self::currentErrorHandler() !== $this->errorHandler; ++$i) {
            restore_error_handler();
        }

        for ($i = 0; $i < 10 && self::currentExceptionHandler() !== $this->exceptionHandler; ++$i) {
            restore_exception_handler();
        }
        $this->kernel = null;
    }

    /**
     * @param array<string, mixed> $config
     */
    protected function boot(array $config = []): TestKernel
    {
        $this->kernel = new TestKernel($config);
        $this->kernel->boot();

        return $this->kernel;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $class): object
    {
        $container = $this->kernel?->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $service = $container->has('test.' . $class) ? $container->get('test.' . $class) : $container->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    protected function fake(): FakeTelegram
    {
        return $this->service(FakeTelegram::class);
    }

    protected function logger(): MemoryLogger
    {
        $logger = $this->kernel?->getContainer()->get('logger');
        self::assertInstanceOf(MemoryLogger::class, $logger);

        return $logger;
    }

    protected function listener(): Listener
    {
        return $this->service(Listener::class);
    }

    private static function currentErrorHandler(): mixed
    {
        $handler = set_error_handler(static fn(): bool => false);
        restore_error_handler();

        return $handler;
    }

    private static function currentExceptionHandler(): mixed
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();

        return $handler;
    }
}
