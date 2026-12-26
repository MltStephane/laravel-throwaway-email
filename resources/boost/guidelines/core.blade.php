## Throwaway Email

Refuses disposable email addresses, from a domain list bundled with the package (no network call, no cache).

- Validate with `new NotThrowaway` or the string `not_throwaway`, always next to the `email` rule: malformed values pass.
- Outside validation, use the `ThrowawayEmail` facade. Do not write your own domain list or regex.
- To accept or refuse a domain, edit `allow` or `deny` in `config/throwaway-email.php`. Never edit files in `vendor/`.
- In tests, call `ThrowawayEmail::fake('spam.test')` rather than relying on a real domain.
- Before adding the rule to an update form, exempt the unchanged address, or existing users can no longer save.
- Debug with `php artisan throwaway:check jane@@example.com --json`. Count existing accounts with `php artisan throwaway:audit --json`.

@verbatim
<code-snippet name="Refuse throwaway addresses" lang="php">
use MltStephane\ThrowawayEmail\Facades\ThrowawayEmail;
use MltStephane\ThrowawayEmail\Rules\NotThrowaway;

$request->validate(['email' => ['required', 'email', new NotThrowaway]]);

ThrowawayEmail::check('jane@mx.mailinator.com')->reason; // Reason::Listed
</code-snippet>
@endverbatim
