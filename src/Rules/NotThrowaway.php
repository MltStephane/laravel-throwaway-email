<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use MltStephane\ThrowawayEmail\Events\ThrowawayEmailDetected;
use MltStephane\ThrowawayEmail\Facades\ThrowawayEmail;
use MltStephane\ThrowawayEmail\Mode;

final class NotThrowaway implements ValidationRule
{
    public const string MESSAGE = 'throwaway-email::validation.not_throwaway';

    /**
     * Malformed values pass: refusing them is the job of the "email" rule.
     */
    public static function passes(mixed $value): bool
    {
        if (! is_string($value)) {
            return true;
        }

        $verdict = ThrowawayEmail::check($value);

        if (! $verdict->throwaway) {
            return true;
        }

        $blocked = Mode::from(config()->string('throwaway-email.mode')) === Mode::Block;

        event(new ThrowawayEmailDetected($verdict, $blocked));

        return ! $blocked;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::passes($value)) {
            $fail(self::MESSAGE)->translate();
        }
    }
}
