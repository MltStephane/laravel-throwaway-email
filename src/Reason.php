<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

enum Reason: string
{
    /** The domain is in the bundled list. */
    case Listed = 'listed';

    /** The domain is in the "deny" config. */
    case Denied = 'denied';

    /** The domain is in the "allow" config. */
    case Allowed = 'allowed';

    /** No entry matches the domain. */
    case Unknown = 'unknown';

    /** No domain can be read from the value. */
    case Invalid = 'invalid';

    public function isThrowaway(): bool
    {
        return $this === self::Listed || $this === self::Denied;
    }
}
