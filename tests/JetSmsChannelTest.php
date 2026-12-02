<?php

namespace NotificationChannels\JetSms\Test;

use BahriCanli\JetSms\ShortMessage;
use Illuminate\Container\Container;
use Mockery as M;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use NotificationChannels\JetSms\JetSms;
use Illuminate\Notifications\Notification;
use NotificationChannels\JetSms\JetSmsChannel;
use BahriCanli\JetSms\Http\Responses\JetSmsResponseInterface;
use NotificationChannels\JetSms\Exceptions\CouldNotSendNotification;

class JetSmsChannelTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var JetSmsChannel
     */
    private $channel;

    /**
     * @var JetSmsResponseInterface
     */
    private $responseInterface;

    private $previousFacadeApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousFacadeApp = JetSms::getFacadeApplication();
        JetSms::setFacadeApplication(new Container());
        $this->channel = new JetSmsChannel();
        $this->responseInterface = M::mock(JetSmsResponseInterface::class);
    }

    protected function tearDown(): void
    {
        JetSms::clearResolvedInstance('jet-sms');
        JetSms::setFacadeApplication($this->previousFacadeApp);

        parent::tearDown();
    }

    public function test_it_sends_notification()
    {
        $service = M::mock();
        $service->shouldReceive('sendShortMessage')
            ->once()
            ->with('+1234567890', 'foo')
            ->andReturn($this->responseInterface);
        JetSms::swap($service);

        $this->channel->send(new TestNotifiable(), new TestNotification());
    }

    public function test_it_throws_exception_if_no_receiver_provided()
    {
        $this->expectException(CouldNotSendNotification::class);

        $this->channel->send(new EmptyTestNotifiable(), new TestNotification());
    }

    public function test_it_uses_the_recipient_from_a_short_message(): void
    {
        $message = new ShortMessage('+1234567890', 'foo');
        $notification = new class($message) extends Notification {
            private $message;

            public function __construct(ShortMessage $message)
            {
                $this->message = $message;
            }

            public function toJetSms($notifiable): ShortMessage
            {
                return $this->message;
            }
        };
        $service = M::mock();
        $service->shouldReceive('sendShortMessage')->once()
            ->with($message)
            ->andReturn($this->responseInterface);
        JetSms::swap($service);

        $this->channel->send(new \stdClass(), $notification);
    }
}

class TestNotifiable
{
    public function routeNotificationFor()
    {
        return '+1234567890';
    }
}

class TestNotification extends Notification
{
    public function via($notifiable)
    {
        return [JetSmsChannel::class];
    }

    public function toJetSms($notifiable)
    {
        return 'foo';
    }
}

class EmptyTestNotifiable
{
    public function routeNotificationFor()
    {
        return '';
    }
}
