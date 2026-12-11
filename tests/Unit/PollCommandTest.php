<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Symfony\Command\PollCommand;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\BundleConfig;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(PollCommand::class)]
#[CoversClass(TelegramBotApiClientBundle::class)]
#[CoversClass(BundleConfig::class)]
#[CoversClass(TelegramFactory::class)]
final class PollCommandTest extends BundleTestCase
{
    public function testUpdatesAreDispatchedUpToTheLimit(): void
    {
        $tester = $this->command();
        $this->fake()->willReturn('getUpdates', [self::message(1, 'one'), self::message(2, 'two'), self::message(3, 'three')]);

        self::assertSame(Command::SUCCESS, $tester->execute(['--limit' => '2']));
        self::assertSame(['one', 'two'], $this->listener()->heard);
    }

    public function testTheConfiguredTimeoutAndKindsAreAskedFor(): void
    {
        $tester = $this->command(['long_polling' => ['timeout' => 5, 'allowed_updates' => ['message', 'callback_query']]]);
        $this->fake()->willReturn('getUpdates', [self::message(1, 'one')]);

        $tester->execute(['--limit' => '1']);

        $call = $this->fake()->lastCall('getUpdates');
        self::assertSame(5, $call->parameter('timeout'));
        self::assertSame(['message', 'callback_query'], $call->parameter('allowed_updates'));
    }

    public function testTelegramHoldsTheRequestForHalfAMinuteByDefault(): void
    {
        $tester = $this->command();
        $this->fake()->willReturn('getUpdates', [self::message(1, 'one')]);

        $tester->execute(['--limit' => '1']);

        self::assertSame(30, $this->fake()->lastCall('getUpdates')->parameter('timeout'));
    }

    public function testAFailingListenerIsLoggedAndPollingGoesOn(): void
    {
        $tester = $this->command();
        $this->fake()->willReturn('getUpdates', [self::message(1, 'fail'), self::message(2, 'two')]);

        self::assertSame(Command::SUCCESS, $tester->execute(['--limit' => '2']));
        self::assertSame(['two'], $this->listener()->heard);
        self::assertStringContainsString('Update 1: The listener failed.', $tester->getDisplay());
        self::assertSame(['error: A listener failed on update 1: The listener failed.'], $this->logger()->records);
    }

    public function testStopOnErrorStops(): void
    {
        $tester = $this->command();
        $this->fake()->willReturn('getUpdates', [self::message(1, 'fail'), self::message(2, 'two')]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The listener failed.');

        $tester->execute(['--limit' => '2', '--stop-on-error' => true]);
    }

    public function testASignalStopsAfterTheCurrentUpdate(): void
    {
        $tester = $this->command();
        $this->fake()->willReturn('getUpdates', [self::message(1, 'one'), self::message(2, 'two')]);
        $command = $this->service(PollCommand::class);

        self::assertFalse($command->handleSignal(\SIGTERM));
        $tester->execute([]);

        self::assertSame(['one'], $this->listener()->heard);
    }

    public function testItListensForInterruptAndTerminate(): void
    {
        $this->boot();

        self::assertSame([\SIGINT, \SIGTERM], $this->service(PollCommand::class)->getSubscribedSignals());
    }

    public function testTheLimitIsAPositiveNumber(): void
    {
        $tester = $this->command();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The limit must be a positive number.');

        $tester->execute(['--limit' => '0']);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function command(array $config = []): CommandTester
    {
        $application = new Application($this->boot($config));
        $application->setAutoExit(false);

        return new CommandTester($application->find('telegram:poll'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function message(int $id, string $text): array
    {
        return ['update_id' => $id, 'message' => ['text' => $text]];
    }
}
