# JetSms Notification Channel for Laravel

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Tests](https://github.com/bmericc/jet-sms/actions/workflows/tests.yml/badge.svg)](https://github.com/bmericc/jet-sms/actions/workflows/tests.yml)

This package sends Laravel notifications through [JetSms](http://www.jetsms.net).
It supports Laravel 5.3 through 13 on PHP 7.3, 7.4, or 8.x, subject to your Laravel version's PHP requirements. Laravel 13 requires PHP 8.3 or newer. Composer's security policy may block installations of end-of-life Laravel releases that have known advisories.

## Contents

- [Installation](#installation)
    - [Setting up the JetSms service](#setting-up-the-jetSms-service)
- [Usage](#usage)
    - [Available methods](#available-methods)
    - [Available events](#available-events)
- [Changelog](#changelog)
- [Testing](#testing)
- [Security](#security)
- [Contributing](#contributing)
- [Credits](#credits)
- [License](#license)


## Installation

Run these Composer commands in your Laravel application to install the package and register its JetSms client repository.

```bash
composer config repositories.jet-sms git https://github.com/bmericc/jet-sms.git
composer config repositories.jet-sms-php git https://github.com/bmericc/jet-sms-php.git
composer require bmericc/jet-sms
```

Laravel 5.5 and later discover the service provider automatically. On Laravel 5.3 or 5.4, add it to `providers` in `config/app.php`.

```php
NotificationChannels\JetSms\JetSmsServiceProvider::class,
```

### Setting up the JetSms service

Add your desired client, username, password, originator (outbox name, sender name) and request timeout
configuration to your `config/services.php` file:
                                                                     
```php
...
    'JetSms' => [
        'client'     => 'http', // or xml
        'http'       => [
            'endpoint' => 'https://service.jetsms.com.tr/SMS-Web/HttpSmsSend',
        ],
        'xml'        => [
            'endpoint' => 'www.biotekno.biz:8080/SMS-Web/xmlsms',
        ],
        'username'   => '',
        'password'   => '',
        'originator' => "", // Sender name.
        'timeout'    => 60,
    ],
...
```

## Usage

Now you can use the channel in your via() method inside the notification:

```php
use Illuminate\Notifications\Notification;
use NotificationChannels\JetSms\JetSmsChannel;

class ResetPasswordWasRequested extends Notification
{
    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [JetSmsChannel::class];
    }
    
    /**
     * Get the JetSms representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return string|\BahriCanli\JetSms\ShortMessage
     */
    public function toJetSms($notifiable)
    {
        return "Test notification";
    }
}
```

Don't forget to place the dedicated method for JetSms inside your notifiables. (e.g. User)

```php
class User extends Authenticatable
{
    use Notifiable;
    
    public function routeNotificationForJetSms()
    {
        return "905123456789";
    }
}
```

### Available methods

Import `NotificationChannels\JetSms\JetSms` to send short messages directly. A notification can also return a `BahriCanli\JetSms\ShortMessage` instance from `toJetSms()` with the recipient and message body.

Examples:
```php
JetSms::sendShortMessage($to, $message);
JetSms::sendShortMessages([[
    'recipient' => $to,
    'message'   => $message,
], [
    'recipient' => $anotherTo,
    'message'   => $anotherMessage,
]]);
```

See the [JetSms PHP client](https://github.com/bmericc/jet-sms-php) for more information.

### Available events

JetSms Notification channel comes with handy events which provides the required information about the SMS messages.

1. **Message Was Sent** (`NotificationChannels\JetSms\Events\MessageWasSent`)
2. **Messages Were Sent** (`NotificationChannels\JetSms\Events\MessagesWereSent`)
3. **Sending Message** (`NotificationChannels\JetSms\Events\SendingMessage`)
4. **Sending Messages** (`NotificationChannels\JetSms\Events\SendingMessages`)

Example:

```php
namespace App\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use NotificationChannels\JetSms\Events\MessageWasSent;

class SentMessageHandler
{
    /**
     * Handle the event.
     *
     * @param  MessageWasSent  $event
     * @return void
     */
    public function handle(MessageWasSent $event)
    {
        $response = $event->response;
        $message = $event->message;
    }
}
```

### Notes

$response->groupId() will throw BadMethodCallException if the client is set to 'http'. 
$response->messageReportIdentifiers() will throw BadMethodCallException if the client is set to 'xml'.

change client configuration with caution.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Testing

``` bash
$ composer test
```

## Security

If you discover any security related issues, please email erdemkeren@gmail.com instead of using the issue tracker.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Credits

- [Hilmi Erdem KEREN](https://github.com/erdemkeren)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
