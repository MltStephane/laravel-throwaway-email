# laravel-throwaway-email

[![tests](https://github.com/MltStephane/laravel-throwaway-email/actions/workflows/tests.yml/badge.svg)](https://github.com/MltStephane/laravel-throwaway-email/actions/workflows/tests.yml)

Refuse disposable email addresses in Laravel. One validation rule, no setup, no network call.

```bash
composer require mltstephane/laravel-throwaway-email
```

Requires PHP 8.3+ and Laravel 12 or 13.

## AI agent instructions

Paste this into your coding agent, from the root of your Laravel app:

```text
Refuse disposable email addresses in this Laravel app with mltstephane/laravel-throwaway-email.

1. Install
   - Check that the app runs PHP 8.3+ and Laravel 12 or 13. If not, stop and tell me.
   - Run: composer require mltstephane/laravel-throwaway-email
   - The service provider is auto-discovered. Do not publish the config unless a domain must be allowed or denied.

2. Implement
   - Find every place where a user sets an email address: registration, profile update, invitation, checkout, API. Look in form requests, controllers, Livewire components and Fortify actions.
   - Add `new NotThrowaway` (MltStephane\ThrowawayEmail\Rules\NotThrowaway) next to the existing `email` rule. Keep the other rules.
   - Do not add it to login or password reset: existing users must still get in.
   - On update forms, apply it only when the address changes, or existing users can no longer save.
   - Do not write your own domain list or regex, and do not edit files in vendor/.

3. Test, in this app's test suite and style (Pest or PHPUnit)
   - Call `ThrowawayEmail::fake('spam.test')` (MltStephane\ThrowawayEmail\Facades\ThrowawayEmail) at the start of each test: only spam.test is then throwaway.
   - For each form changed, test that jane@spam.test is refused with an error on the email field and nothing is saved, and that a normal address is accepted.
   - For each update form, test that a user who already has a spam.test address can save without changing it.
   - Remove the rule for a moment: the refusal test must fail. Put it back.
   - If the app uses `email:dns`, spam.test is refused for lack of DNS records: fake a domain that passes that check instead.

   Example, to adapt to the real route and fields:

   it('refuses a throwaway address at registration', function () {
       ThrowawayEmail::fake('spam.test');

       $this->post('/register', [
           'name' => 'Jane',
           'email' => 'jane@spam.test',
           'password' => 'a-long-password',
           'password_confirmation' => 'a-long-password',
       ])->assertSessionHasErrors('email');

       $this->assertDatabaseMissing('users', ['email' => 'jane@spam.test']);
   });

4. Verify
   - Run the test suite.
   - Run: php artisan throwaway:check jane@mailinator.com --json
     It must report "throwaway": true. Exit code 1 is expected.
   - Tell me which forms you changed, which you left out and why.
```

The package also ships guidelines for [Laravel Boost](https://laravel.com/docs/boost): select it when you run `php artisan boost:install`.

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

## The list

The domains come from [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) (CC0) and are bundled with the package. A weekly job opens a pull request with the changes, and stops if a common provider such as Gmail or Outlook would be refused. The new list reaches you with the next release, through `composer update`.

A list never catches everything: a new service, or a real mailbox opened for the occasion, will pass. Combine it with email verification and rate limiting.

## License

[MIT](LICENSE)
