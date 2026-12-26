<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Facades;

use Illuminate\Support\Facades\Facade;
use MltStephane\ThrowawayEmail\Detector;
use MltStephane\ThrowawayEmail\DomainList;
use MltStephane\ThrowawayEmail\Verdict;

/**
 * @method static Verdict check(string $email)
 * @method static bool isThrowaway(string $email)
 *
 * @see Detector
 */
final class ThrowawayEmail extends Facade
{
    /** Resolved on each call, so a config change applies at once. */
    protected static $cached = false;

    /**
     * Treats only the given domains as throwaway, whatever the list and config.
     */
    public static function fake(string ...$domains): Detector
    {
        $detector = new Detector(DomainList::of([]), deny: $domains);

        self::swap($detector);

        return $detector;
    }

    protected static function getFacadeAccessor(): string
    {
        return Detector::class;
    }
}
