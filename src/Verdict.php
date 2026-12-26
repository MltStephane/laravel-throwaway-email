<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Holds the domain only, never the full address: safe to log.
 *
 * @implements Arrayable<string, bool|string|null>
 */
final readonly class Verdict implements Arrayable
{
    public bool $throwaway;

    /**
     * @param  string|null  $domain  normalized domain of the address
     * @param  string|null  $matched  entry that decided, which may be a parent of the domain
     */
    public function __construct(
        public Reason $reason,
        public ?string $domain = null,
        public ?string $matched = null,
    ) {
        $this->throwaway = $reason->isThrowaway();
    }

    /**
     * @return array{throwaway: bool, reason: string, domain: string|null, matched: string|null}
     */
    public function toArray(): array
    {
        return [
            'throwaway' => $this->throwaway,
            'reason' => $this->reason->value,
            'domain' => $this->domain,
            'matched' => $this->matched,
        ];
    }
}
