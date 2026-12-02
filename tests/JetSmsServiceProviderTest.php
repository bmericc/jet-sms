<?php

namespace NotificationChannels\JetSms\Test;

use BahriCanli\JetSms\Http\Clients\JetSmsClientInterface;
use BahriCanli\JetSms\Http\Clients\JetSmsHttpClient;
use BahriCanli\JetSms\Http\Responses\JetSmsHttpResponse;
use BahriCanli\JetSms\ShortMessageCollection;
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
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use NotificationChannels\JetSms\Events\MessageWasSent;
use NotificationChannels\JetSms\Events\MessagesWereSent;
use NotificationChannels\JetSms\Events\SendingMessage;
use NotificationChannels\JetSms\Events\SendingMessages;
use NotificationChannels\JetSms\JetSms;
use NotificationChannels\JetSms\JetSmsChannel;
use NotificationChannels\JetSms\JetSmsServiceProvider;
use PHPUnit\Framework\TestCase;

class JetSmsServiceProviderTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private $app;
    private $previousContainer;
    private $previousFacadeApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacadeApp = JetSms::getFacadeApplication();

        $this->app = new Application();
        $this->app->instance('config', new Repository());
        JetSms::setFacadeApplication($this->app);
        $this->app->register(BusServiceProvider::class);
        $this->app->register(NotificationServiceProvider::class);
        $this->app->register(JetSmsServiceProvider::class);
    }

    protected function tearDown(): void
    {
        JetSms::clearResolvedInstance('jet-sms');
        JetSms::setFacadeApplication($this->previousFacadeApp);
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function test_it_sends_a_laravel_notification_through_the_registered_provider(): void
    {
        $app = $this->app;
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
    }

    public function test_it_dispatches_events_around_bulk_delivery(): void
    {
        $sequence = [];
        $response = new JetSmsHttpResponse('Status=0');
        $client = Mockery::mock(JetSmsClientInterface::class);
        $client->shouldReceive('sendShortMessages')->once()
            ->andReturnUsing(function (ShortMessageCollection $messages) use (&$sequence, $response) {
                $sequence[] = $messages;

                return $response;
            });
        $this->app->instance(JetSmsClientInterface::class, $client);

        $this->app['events']->listen(SendingMessages::class, function (SendingMessages $event) use (&$sequence) {
            $sequence[] = $event;
        });
        $this->app['events']->listen(MessagesWereSent::class, function (MessagesWereSent $event) use (&$sequence) {
            $sequence[] = $event;
        });

        $result = JetSms::sendShortMessages([
            ['recipient' => '+1234567890', 'message' => 'First'],
            ['recipient' => '+1234567891', 'message' => 'Second'],
        ]);

        $this->assertCount(3, $sequence);
        [$before, $messages, $after] = $sequence;
        $this->assertInstanceOf(SendingMessages::class, $before);
        $this->assertInstanceOf(MessagesWereSent::class, $after);
        $this->assertSame($messages, $before->messages);
        $this->assertSame($messages, $after->messages);
        $this->assertSame($response, $after->response);
        $this->assertSame($response, $result);
    }
}
