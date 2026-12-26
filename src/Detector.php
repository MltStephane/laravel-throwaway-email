<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

final readonly class Detector
{
    private DomainList $allow;

    private DomainList $deny;

    /**
     * @param  array<array-key, string>  $allow
     * @param  array<array-key, string>  $deny
     */
    public function __construct(private DomainList $list, array $allow = [], array $deny = [])
    {
        $this->allow = DomainList::of(self::normalize($allow));
        $this->deny = DomainList::of(self::normalize($deny));
    }

    public function check(string $email): Verdict
    {
        $domain = Domain::from($email);

        if ($domain === null) {
            return new Verdict(Reason::Invalid);
        }

        foreach (Domain::lineage($domain) as $candidate) {
            $reason = match (true) {
                $this->allow->contains($candidate) => Reason::Allowed,
                $this->deny->contains($candidate) => Reason::Denied,
                $this->list->contains($candidate) => Reason::Listed,
                default => null,
            };

            if ($reason !== null) {
                return new Verdict($reason, $domain, $candidate);
            }
        }

        return new Verdict(Reason::Unknown, $domain);
    }

    public function isThrowaway(string $email): bool
    {
        return $this->check($email)->throwaway;
    }

    /**
     * @param  array<array-key, string>  $domains
     * @return list<string>
     */
    private static function normalize(array $domains): array
    {
        return array_values(array_filter(array_map(Domain::from(...), $domains)));
    }
}
