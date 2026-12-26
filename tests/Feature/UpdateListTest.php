<?php

declare(strict_types=1);

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->list = file_get_contents(__DIR__.'/../../resources/lists/domains.txt');
    $this->source = tempnam(sys_get_temp_dir(), 'source');
    $this->target = tempnam(sys_get_temp_dir(), 'target');
    file_put_contents($this->target, $this->list);

    $this->updateWith = function (string $contents): ProcessResult {
        file_put_contents($this->source, $contents);

        return Process::run([PHP_BINARY, __DIR__.'/../../bin/update-list.php', $this->source, $this->target]);
    };
});

afterEach(function () {
    unlink($this->source);
    unlink($this->target);
});

it('refuses a list that looks wrong and writes nothing', function (string $entry, string $error) {
    $result = ($this->updateWith)($this->list.$entry."\n");

    expect($result->exitCode())->toBe(1)
        ->and($result->errorOutput())->toContain($error)
        ->and(file_get_contents($this->target))->toBe($this->list);
})->with([
    'common provider' => ['gmail.com', 'gmail.com'],
    'parent of a common provider' => ['appleid.com', 'privaterelay.appleid.com'],
    'malformed entry' => ['<html>', 'Malformed'],
]);

it('refuses a truncated list', function () {
    expect(($this->updateWith)("mailinator.com\n")->errorOutput())->toContain('shrank')
        ->and(file_get_contents($this->target))->toBe($this->list);
});

it('adds a new domain', function () {
    $result = ($this->updateWith)($this->list."brand-new-throwaway.test\n");

    expect($result->exitCode())->toBe(0)
        ->and($result->output())->toContain('1 added, 0 removed')
        ->and(file_get_contents($this->target))->toContain("\nbrand-new-throwaway.test\n");
});
