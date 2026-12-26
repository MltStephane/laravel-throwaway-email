<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use MltStephane\ThrowawayEmail\Facades\ThrowawayEmail;
use MltStephane\ThrowawayEmail\Reason;

it('detects a throwaway address however it is written', function (string $email) {
    expect(ThrowawayEmail::check($email))
        ->throwaway->toBeTrue()
        ->reason->toBe(Reason::Listed)
        ->matched->toBe('mailinator.com');
})->with([
    'plain' => 'jane@mailinator.com',
    'uppercase' => 'Jane@MAILINATOR.com',
    'subdomain' => 'jane@a.b.mailinator.com',
    'trailing dot' => 'jane@mailinator.com.',
    'full-width letters' => 'jane@mailinator.com',
    'comment' => 'jane@mailinator.com(hello)',
    'comment holding an address' => 'jane@mailinator.com(@gmail.com)',
    'nested comment' => 'jane@mailinator.com(a(@gmail.com)b)',
    'quoted local part' => '"jane@gmail.com"@mailinator.com',
    'quoted parenthesis' => '"("@mailinator.com',
    'bare domain' => 'mailinator.com',
]);

it('catches unusual addresses the email rule accepts', function (string $email) {
    expect(Validator::make(['email' => $email], ['email' => 'email'])->passes())->toBeTrue()
        ->and(ThrowawayEmail::isThrowaway($email))->toBeTrue();
})->with(['jane@(hello)mailinator.com', '"jane@gmail.com"@mailinator.com', 'jane@mailinator.com', 'jane@[mailinator.com]', 'jane@mailinator.com.。', 'jane@。mailinator.com', 'jane@ab--é.mailinator.com']);

it('accepts common providers', function (string $domain) {
    expect(ThrowawayEmail::check("jane@{$domain}")->reason)->toBe(Reason::Unknown);
})->with(fn (): array => file(__DIR__.'/../../bin/protected-domains.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

it('does not match a domain that only ends like a listed one', function () {
    ThrowawayEmail::fake('spam.test');

    expect(ThrowawayEmail::isThrowaway('jane@notspam.test'))->toBeFalse()
        ->and(ThrowawayEmail::isThrowaway('jane@spam.test.example.org'))->toBeFalse();
});

it('reports a value without a domain as invalid', function (string $value) {
    expect(ThrowawayEmail::check($value))
        ->reason->toBe(Reason::Invalid)
        ->throwaway->toBeFalse()
        ->domain->toBeNull();
})->with(['', 'jane@', '@', 'jane@'.str_repeat('a.', 50_000).'com', "jane@\xff\xfe"]);

it('reads internationalized domains', function () {
    config(['throwaway-email.deny' => ['jetéable.fr']]);

    expect(ThrowawayEmail::check('jane@JETÉABLE.fr'))
        ->reason->toBe(Reason::Denied)
        ->domain->toBe('xn--jetable-dya.fr');
});

it('lets the most specific entry win', function () {
    config([
        'throwaway-email.allow' => ['team.mailinator.com', 'both.test'],
        'throwaway-email.deny' => ['Spam.test', 'bad.both.test', 'both.test', 'tk'],
    ]);

    expect(ThrowawayEmail::check('jane@team.mailinator.com')->reason)->toBe(Reason::Allowed)
        ->and(ThrowawayEmail::check('jane@mailinator.com')->reason)->toBe(Reason::Listed)
        ->and(ThrowawayEmail::check('jane@mx.spam.test')->reason)->toBe(Reason::Denied)
        ->and(ThrowawayEmail::check('jane@both.test')->reason)->toBe(Reason::Allowed)
        ->and(ThrowawayEmail::check('jane@bad.both.test')->reason)->toBe(Reason::Denied)
        ->and(ThrowawayEmail::check('jane@anything.tk')->reason)->toBe(Reason::Denied);
});

it('fakes the list', function () {
    ThrowawayEmail::fake('spam.test');

    expect(ThrowawayEmail::isThrowaway('jane@spam.test'))->toBeTrue()
        ->and(ThrowawayEmail::isThrowaway('jane@mailinator.com'))->toBeFalse();
});
