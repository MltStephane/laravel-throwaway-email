<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Tests;

use MltStephane\ThrowawayEmail\ThrowawayEmailServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [ThrowawayEmailServiceProvider::class];
    }
}
