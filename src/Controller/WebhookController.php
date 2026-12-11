<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Controller;

use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives an update from Telegram and dispatches it as a Symfony event.
 *
 * A request without the configured secret token gets 403 and a body that is not an update 400; neither is
 * dispatched. A listener that throws makes the response a 500, so Telegram delivers the update again later.
 */
final readonly class WebhookController
{
    public function __construct(
        private WebhookRequestParser $parser,
        private UpdateDispatcher $dispatcher,
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $update = $this->parser->parse($request->getContent(), $request->headers->get('X-Telegram-Bot-Api-Secret-Token'));
        } catch (InvalidWebhookRequestException) {
            return new Response('', Response::HTTP_FORBIDDEN);
        } catch (TelegramExceptionInterface) {
            return new Response('', Response::HTTP_BAD_REQUEST);
        }

        $this->dispatcher->dispatch($update);

        return new Response();
    }
}
