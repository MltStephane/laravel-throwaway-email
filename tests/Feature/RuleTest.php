<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use MltStephane\ThrowawayEmail\Events\ThrowawayEmailDetected;
use MltStephane\ThrowawayEmail\Facades\ThrowawayEmail;
use MltStephane\ThrowawayEmail\Rules\NotThrowaway;

dataset('rules', [
    'object' => fn () => new NotThrowaway,
    'string' => fn () => 'not_throwaway',
]);

it('refuses a throwaway address in the current locale', function (mixed $rule) {
    $message = function () use ($rule): string {
        return Validator::make(['email' => 'jane@mailinator.com'], ['email' => [$rule]])->errors()->first('email');
    };

    expect($message())->toStartWith('Please use a permanent email address');

    app()->setLocale('fr');

    expect($message())->toStartWith('Utilisez une adresse email permanente');
})->with('rules');

it('accepts other values', function (mixed $rule, mixed $value) {
    expect(Validator::make(['email' => $value], ['email' => [$rule]])->passes())->toBeTrue();
})->with('rules')->with(['jane@gmail.com', 'not an email', '', null, 42]);

it('keeps a custom message', function () {
    $validator = Validator::make(
        ['email' => 'jane@mailinator.com'],
        ['email' => 'not_throwaway'],
        ['email.not_throwaway' => 'Nope.'],
    );

    expect($validator->errors()->first('email'))->toBe('Nope.');
});

it('only reports in report mode', function (mixed $rule) {
    Event::fake();
    config(['throwaway-email.mode' => 'report']);

    expect(Validator::make(['email' => 'jane@mailinator.com'], ['email' => [$rule]])->passes())->toBeTrue();

    Event::assertDispatched(
        ThrowawayEmailDetected::class,
        fn (ThrowawayEmailDetected $event): bool => ! $event->blocked && $event->verdict->domain === 'mailinator.com',
    );
})->with('rules');

it('sends the event without the address when it blocks', function () {
    Event::fake();

    Validator::make(['email' => 'jane.doe@mailinator.com'], ['email' => new NotThrowaway])->passes();

    Event::assertDispatched(
        ThrowawayEmailDetected::class,
        fn (ThrowawayEmailDetected $event): bool => $event->blocked && ! str_contains(serialize($event), 'jane.doe'),
    );
});

it('rejects an unknown mode', function () {
    config(['throwaway-email.mode' => 'blok']);

    Validator::make(['email' => 'jane@mailinator.com'], ['email' => new NotThrowaway])->passes();
})->throws(ValueError::class);

it('follows the fake', function () {
    ThrowawayEmail::fake('spam.test');

    expect(Validator::make(['email' => 'jane@spam.test'], ['email' => 'not_throwaway'])->fails())->toBeTrue()
        ->and(Validator::make(['email' => 'jane@mailinator.com'], ['email' => 'not_throwaway'])->passes())->toBeTrue();
});
