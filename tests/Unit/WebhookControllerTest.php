<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Symfony\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Symfony\Controller\WebhookController;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\BundleConfig;
use EugeneErg\TelegramBotApiClient\Symfony\DependencyInjection\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Symfony\TelegramBotApiClientBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(WebhookController::class)]
#[CoversClass(TelegramBotApiClientBundle::class)]
#[CoversClass(BundleConfig::class)]
#[CoversClass(TelegramFactory::class)]
final class WebhookControllerTest extends BundleTestCase
{
    private const UPDATE = '{"update_id":7,"message":{"message_id":1,"date":1700000000,"chat":{"id":5,"type":"private"},"text":"%s"}}';

    public function testAnUpdateIsDispatchedAsAnEvent(): void
    {
        $response = $this->post(sprintf(self::UPDATE, 'hi'));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('', $response->getContent());
        self::assertSame(['hi'], $this->listener()->heard);
    }

    public function testTheSecretTokenIsChecked(): void
    {
        $response = $this->post(sprintf(self::UPDATE, 'hi'), ['webhook' => ['secret' => 'the-secret']], 'wrong');

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame([], $this->listener()->heard);
    }

    public function testTheRightSecretTokenPasses(): void
    {
        $response = $this->post(sprintf(self::UPDATE, 'hi'), ['webhook' => ['secret' => 'the-secret']], 'the-secret');

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(['hi'], $this->listener()->heard);
    }

    public function testABodyThatIsNotAnUpdateIsABadRequest(): void
    {
        $response = $this->post('{"no":"update"}');

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    public function testAFailingListenerFailsTheRequestSoTelegramRetries(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The listener failed.');

        $this->post(sprintf(self::UPDATE, 'fail'), catch: false);
    }

    public function testOnlyPostIsRouted(): void
    {
        $response = $this->boot()->handle(Request::create('/telegram/webhook'));

        self::assertSame(Response::HTTP_METHOD_NOT_ALLOWED, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $config
     */
    private function post(string $body, array $config = [], ?string $secret = null, bool $catch = true): Response
    {
        $request = Request::create('/telegram/webhook', 'POST', content: $body);

        if ($secret !== null) {
            $request->headers->set('X-Telegram-Bot-Api-Secret-Token', $secret);
        }

        return $this->boot($config)->handle($request, catch: $catch);
    }
}
