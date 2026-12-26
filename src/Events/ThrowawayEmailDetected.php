<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Events;

use MltStephane\ThrowawayEmail\Verdict;

final readonly class ThrowawayEmailDetected
{
    public function __construct(public Verdict $verdict, public bool $blocked) {}
}
