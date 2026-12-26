<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\ServiceProvider;
use MltStephane\ThrowawayEmail\Console\AuditCommand;
use MltStephane\ThrowawayEmail\Console\CheckCommand;
use MltStephane\ThrowawayEmail\Rules\NotThrowaway;

final class ThrowawayEmailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/throwaway-email.php', 'throwaway-email');

        $this->app->singleton(DomainList::class, DomainList::bundled(...));

        $this->app->bind(Detector::class, function (): Detector {
            /** @var array<array-key, string> $allow */
            $allow = config()->array('throwaway-email.allow');
            /** @var array<array-key, string> $deny */
            $deny = config()->array('throwaway-email.deny');

            return new Detector($this->app->make(DomainList::class), $allow, $deny);
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'throwaway-email');

        $this->callAfterResolving('validator', $this->registerStringRule(...));

        if ($this->app->runningInConsole()) {
            $this->commands([CheckCommand::class, AuditCommand::class]);

            $this->publishes([
                __DIR__.'/../config/throwaway-email.php' => config_path('throwaway-email.php'),
            ], 'throwaway-email-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/throwaway-email'),
            ], 'throwaway-email-lang');
        }
    }

    private function registerStringRule(Factory $validator): void
    {
        $validator->extend(
            'not_throwaway',
            static fn (string $attribute, mixed $value): bool => NotThrowaway::passes($value),
            NotThrowaway::MESSAGE,
        );

        // Translated when the rule fails, not at boot: the locale may change in between.
        $validator->replacer(
            'not_throwaway',
            static fn (string $message): string => $message === NotThrowaway::MESSAGE ? __($message) : $message,
        );
    }
}
