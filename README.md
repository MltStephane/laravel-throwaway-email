# laravel-throwaway-email

[![tests](https://github.com/MltStephane/laravel-throwaway-email/actions/workflows/tests.yml/badge.svg)](https://github.com/MltStephane/laravel-throwaway-email/actions/workflows/tests.yml)

Refuse disposable email addresses in Laravel. One validation rule, no setup, no network call.

```bash
composer require mltstephane/laravel-throwaway-email
```

Requires PHP 8.3+ and Laravel 12 or 13.

## Validate

```php
use MltStephane\ThrowawayEmail\Rules\NotThrowaway;

$request->validate([
    'email' => ['required', 'email', new NotThrowaway],
]);
```

The string form works too: `'email' => 'required|email|not_throwaway'`. Messages ship in English and French.

Subdomains, uppercase, internationalized domains and comments (`jane@(hi)mailinator.com`) are handled. Malformed values pass: keep the `email` rule next to this one.

## Ask why

```php
use MltStephane\ThrowawayEmail\Facades\ThrowawayEmail;

ThrowawayEmail::isThrowaway('jane@mx.mailinator.com'); // true

$verdict = ThrowawayEmail::check('jane@mx.mailinator.com');
$verdict->reason;  // Reason::Listed
$verdict->domain;  // "mx.mailinator.com"
$verdict->matched; // "mailinator.com"
```

## Configure (optional)

```bash
php artisan vendor:publish --tag=throwaway-email-config
```

| Key | Default | Effect |
| --- | --- | --- |
| `mode` | `block` | `report` lets the address through and only sends the event. Also set by `THROWAWAY_EMAIL_MODE`. |
| `allow` | `[]` | Domains always accepted, subdomains included. |
| `deny` | `[]` | Domains always refused, subdomains included. |

The most specific entry wins. For the same domain, `allow` wins.

Each detection sends `ThrowawayEmailDetected`, with the verdict and whether it was blocked. It holds the domain, never the full address. To measure the impact before blocking anyone, start with `report` and listen to it.

## Commands

```bash
php artisan throwaway:check jane@mailinator.com   # exit code 1 if one is throwaway
php artisan throwaway:audit                       # existing users, read-only
php artisan throwaway:audit --model='App\Models\Customer' --column=contact_email
```

Add `--json` for scripts and AI agents.

## Test

```php
ThrowawayEmail::fake('spam.test'); // only spam.test is throwaway
ThrowawayEmail::fake();            // nothing is
```

Your tests no longer depend on the content of the real list.

## AI agents

The package ships guidelines for [Laravel Boost](https://laravel.com/docs/boost): select it when you run `php artisan boost:install`.

## The list

The domains come from [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) (CC0) and are bundled with the package. A weekly job opens a pull request with the changes, and stops if a common provider such as Gmail or Outlook would be refused. The new list reaches you with the next release, through `composer update`.

A list never catches everything: a new service, or a real mailbox opened for the occasion, will pass. Combine it with email verification and rate limiting.

## License

[MIT](LICENSE)
