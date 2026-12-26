<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

enum Mode: string
{
    case Block = 'block';
    case Report = 'report';
}
