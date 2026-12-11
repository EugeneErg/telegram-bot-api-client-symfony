<?php

declare(strict_types=1);

use EugeneErg\TelegramBotApiClient\Symfony\Controller\WebhookController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('telegram_webhook', '/telegram/webhook')
        ->controller(WebhookController::class)
        ->methods(['POST']);
};
