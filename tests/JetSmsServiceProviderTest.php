<?php

namespace NotificationChannels\JetSms\Test;

use BahriCanli\JetSms\Http\Clients\JetSmsClientInterface;
use BahriCanli\JetSms\Http\Clients\JetSmsHttpClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\NotificationServiceProvider;
use NotificationChannels\JetSms\Events\MessageWasSent;
use NotificationChannels\JetSms\Events\SendingMessage;
use NotificationChannels\JetSms\JetSms;
use NotificationChannels\JetSms\JetSmsChannel;
use NotificationChannels\JetSms\JetSmsServiceProvider;
use PHPUnit\Framework\TestCase;

class JetSmsServiceProviderTest extends TestCase
{
    public function test_it_sends_a_laravel_notification_through_the_registered_provider(): void
    {
        $previousContainer = Container::getInstance();
        $previousFacadeApp = JetSms::getFacadeApplication();

        try {
            $app = new Application();
            $app->instance('config', new Repository());
            JetSms::setFacadeApplication($app);
            $app->register(BusServiceProvider::class);
            $app->register(NotificationServiceProvider::class);
            $app->register(JetSmsServiceProvider::class);

            $this->assertInstanceOf(JetSmsHttpClient::class, $app->make(JetSmsClientInterface::class));

            $requests = [];
            $handler = HandlerStack::create(new MockHandler([new Response(200, [], 'Status=0')]));
            $handler->push(Middleware::history($requests));
            $app->instance(JetSmsClientInterface::class, new JetSmsHttpClient(
                new Client(['handler' => $handler]),
                'https://jetsms.example/send',
                'username',
                'password',
                'originator'
            ));

            $events = [];
            $app['events']->listen(SendingMessage::class, function (SendingMessage $event) use (&$events) {
                $events[] = $event;
            });
            $app['events']->listen(MessageWasSent::class, function (MessageWasSent $event) use (&$events) {
                $events[] = $event;
            });

            $notifiable = new class {
                use Notifiable;

                public function routeNotificationForJetSms()
                {
                    return '+1234567890';
                }
            };
            $notification = new class extends Notification {
                public function via($notifiable)
                {
                    return [JetSmsChannel::class];
                }

                public function toJetSms($notifiable)
                {
                    return 'Test notification';
                }
            };

            $notifiable->notify($notification);

            $this->assertCount(1, $requests);
            parse_str((string) $requests[0]['request']->getBody(), $payload);
            $this->assertSame('+1234567890', $payload['Msisdns']);
            $this->assertSame('Test notification', $payload['Messages']);

            $this->assertCount(2, $events);
            $this->assertInstanceOf(SendingMessage::class, $events[0]);
            $this->assertInstanceOf(MessageWasSent::class, $events[1]);
            $this->assertSame($events[0]->message, $events[1]->message);
            $this->assertTrue($events[1]->response->isSuccessful());
        } finally {
            JetSms::clearResolvedInstance('jet-sms');
            JetSms::setFacadeApplication($previousFacadeApp);
            Container::setInstance($previousContainer);
        }
    }
}
