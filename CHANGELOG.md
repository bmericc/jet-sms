# Changelog

All notable changes to `JetSms` will be documented in this file

## 2.2.0 - 2026-12-02

- Support Laravel 5.3 through 13, including JetSms PHP client versions compatible with Guzzle 6 and 7.
- Require JetSms PHP 2.0.1 or later in the 2.x series for PHP compatibility fixes.
- Register the JetSms provider through Laravel package discovery on Laravel 5.5 and later.
- Test notification delivery across Laravel versions in GitHub Actions, including Laravel 13 on PHP 8.6.

## 2.0.0 - 2017-02-28

_This update includes api-breaking changes._

- JetSms client functionality is not handed by this package anymore.
- Inherits the common functionality from `erdemkeren/jet-sms-php`.
- Replaces the `JetSMSMessage` class with `ShortMessage` class.
- Adds `MessagesWereSent` and `SendingMessages` events.
- All class names and namespaces which contains `JetSMS` has been changed with `JetSms` for better camel case support.
- Updates test for new implementations.
- Updates docs.

## 1.0.0 - 2016-11-22
- First release of the package.
