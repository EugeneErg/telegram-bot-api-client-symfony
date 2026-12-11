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

    protected function tearDown(): void
    {
        // the cache stays until the run ends: a compiled container loads its lazy parts from it
        $this->kernel?->shutdown();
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
}
