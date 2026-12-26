<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

it('checks addresses as json', function () {
    $exitCode = Artisan::call('throwaway:check', ['emails' => ['jane@x.mailinator.com', 'jane@gmail.com'], '--json' => true]);

    expect($exitCode)->toBe(1)
        ->and(json_decode(Artisan::output(), true))->toBe([
            ['input' => 'jane@x.mailinator.com', 'throwaway' => true, 'reason' => 'listed', 'domain' => 'x.mailinator.com', 'matched' => 'mailinator.com'],
            ['input' => 'jane@gmail.com', 'throwaway' => false, 'reason' => 'unknown', 'domain' => 'gmail.com', 'matched' => null],
        ]);
});

it('exits with 0 when no address is throwaway', function () {
    $this->artisan('throwaway:check', ['emails' => ['jane@gmail.com']])->assertExitCode(0);
});

beforeEach(function () {
    config(['database.default' => 'testing', 'auth.providers.users.model' => User::class]);
    Schema::create('users', function ($table) {
        $table->id();
        $table->string('email')->nullable();
        $table->timestamps();
    });
});

it('audits the existing users without printing addresses', function () {
    foreach (['jane@gmail.com', 'secret@mailinator.com', null] as $email) {
        (new User)->forceFill(['email' => $email])->save();
    }

    $exitCode = Artisan::call('throwaway:audit', ['--json' => true]);
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->not->toContain('secret')
        ->and(json_decode($output, true))->toBe([
            'model' => User::class,
            'checked' => 3,
            'throwaway' => 1,
            'records' => [['key' => 2, 'domain' => 'mailinator.com', 'matched' => 'mailinator.com']],
        ]);
});

it('refuses to audit a class that is not a model', function () {
    $this->artisan('throwaway:audit', ['--model' => 'Nope'])->assertExitCode(2);
});

it('refuses to audit an attribute that does not exist', function () {
    (new User)->forceFill(['email' => 'jane@mailinator.com'])->save();

    $this->artisan('throwaway:audit', ['--column' => 'emial'])->assertExitCode(2);
});
