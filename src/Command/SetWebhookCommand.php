<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Command;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Tells Telegram where to send updates, with the configured secret token and update kinds.
 */
#[AsCommand('telegram:webhook:set', 'Tell Telegram to send updates to a URL')]
final class SetWebhookCommand extends Command
{
    /**
     * @param list<string> $allowedUpdates
     */
    public function __construct(
        private readonly Bot $bot,
        private readonly ?string $secret,
        private readonly array $allowedUpdates,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('url', InputArgument::REQUIRED, 'The HTTPS URL of the webhook route, e.g. https://example.com/telegram/webhook')
            ->addOption('drop-pending-updates', null, InputOption::VALUE_NONE, 'Drop the updates that are waiting to be delivered');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $url = $input->getArgument('url');

        $this->bot->setWebhook(new WebhookSettings(
            \is_string($url) ? $url : '',
            $this->secret === null ? null : new WebhookSecret($this->secret),
            allowedUpdates: array_map(UpdateType::from(...), $this->allowedUpdates),
            dropPendingUpdates: $input->getOption('drop-pending-updates') === true,
        ));

        $output->writeln(sprintf('Telegram now sends updates to %s%s.', \is_string($url) ? $url : '', $this->secret === null ? '' : ' with the secret token'));

        return Command::SUCCESS;
    }
}
