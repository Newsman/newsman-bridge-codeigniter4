# NewsMAN for CodeIgniter 4

Makes the [NewsMAN PHP SDK](https://github.com/Newsman/newsman-sdk-php) at home
in a CodeIgniter 4 application:

- the settings in `.env` or in a config class;
- the API client as a service (`service('newsman')`);
- the calls in CodeIgniter's log;
- a spark command (`php spark newsman lists`).

It holds no API logic of its own: everything NewsMAN can do is in the SDK. CodeIgniter 4.4 and
above, PHP 8.1 and above.

## Install

```bash
composer require newsman/newsman-bridge-codeigniter4
```

CodeIgniter finds the services and the command of the package by itself (module discovery of
Composer packages, on by default in `app/Config/Modules.php`).

Set the account in `.env`:

```ini
newsman.userId = 1234
newsman.apiKey = your-api-key
```

Other settings, with their defaults: `newsman.token` (user id, a dash and the API key in one
value), `newsman.userAgentSuffix` (`codeigniter4`), `newsman.timeout` (seconds),
`newsman.logCalls` (`false`), `newsman.log` (`true`), `newsman.mailListId`,
`newsman.mailAccountId`.

Or in a class of your own, which wins over the one of the package:

```php
// app/Config/Newsman.php
namespace Config;

class Newsman extends \Newsman\Bridge\CodeIgniter4\Config\Newsman
{
    public string $userAgentSuffix = 'my-app/1.0';
    public array $curlOptions = [CURLOPT_PROXY => 'http://proxy:3128'];
}
```

## The client

```php
$lists = service('newsman')->list()->all();
service('newsman')->subscriber()->saveSubscribe($listId, $email, 'Ana', 'Pop', $ip);
```

`service('newsman')` is the SDK's `Newsman\Sdk\Client`. It throws
`Newsman\Sdk\Exception\InvalidArgumentException` when the account is not set. Code that has
to cope with that asks the provider:

```php
$newsman = service('newsmanProvider');
if ($newsman->isConfigured()) {
    $newsman->get()->subscriber()->saveSubscribe(...);
}
```

The provider implements `Newsman\Sdk\ClientProviderInterface`, the interface the bridges of
the other platforms share.

## Mail

CodeIgniter's Email class sends through SMTP: NewsMAN gives an SMTP account for transactional
mail, set it in `app/Config/Email.php`. To send through the API instead, from your own code:

```php
use Newsman\Sdk\Message\Email;

service('newsmanMailer')->send(
    Email::create()->from('shop@example.org', 'My shop')->to($email)->subject('Your order')->html($html)
);
```

`newsmanMailer` is the SDK's `TransactionalMailer` with the list of `newsman.mailListId` (and
`newsman.mailAccountId` when the list has several SMTP accounts).

## The log

A failed call is written to CodeIgniter's log as an error (the SDK reports it as a warning,
which the default threshold of a production application would drop). `newsman.logCalls = true`
adds every call that worked, at the levels debug and info: they show when the threshold of
`app/Config/Logger.php` lets them through. `newsman.log = false` writes nothing. The API key
is never logged.

## The command line tool

```bash
php spark newsman lists
php spark newsman send-status 1234 SEND_ID ana@example.org --json
php spark newsman help
```

It is the `newsman` tool of the SDK (see `docs/guide/cli.md` there) with the account of the
application.

## Tested with

- CodeIgniter 4.7.6 (PHP 8.4) and CodeIgniter 4.4.8 (PHP 8.1): the services and the command
  found by module discovery, the settings from a config class, failed calls in
  `writable/logs`, `php spark newsman` and `newsmanMailer`.

## Working on this package

```bash
composer install
composer check        # coding standard, then the tests
```
