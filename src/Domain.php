<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

final class Domain
{
    /** A quoted local part, or a (possibly nested) comment: both may hold an "@". */
    private const string QUOTED_OR_COMMENT = '/"(?:[^"\\\\]|\\\\.)*"|(\((?:[^()\\\\]|\\\\.|(?1))*\))/s';

    /**
     * Reads the domain of an address, or of a bare domain, as lowercase ASCII.
     */
    public static function from(string $value): ?string
    {
        $value = preg_replace(self::QUOTED_OR_COMMENT, '', $value) ?? $value;
        $at = strrpos($value, '@');
        $domain = $at === false ? $value : substr($value, $at + 1);
        $domain = preg_replace('/\s+/u', '', $domain) ?? '';

        if (preg_match('/[^\x00-\x7F]/', $domain) === 1) {
            $domain = (string) idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        }

        $domain = strtolower(rtrim($domain, '.'));

        return preg_match('/^[a-z0-9_-]+(?:\.[a-z0-9_-]+)*$/', $domain) === 1 ? $domain : null;
    }

    /**
     * The domain, then each parent up to the top-level domain.
     *
     * @return list<string>
     */
    public static function lineage(string $domain): array
    {
        $labels = explode('.', $domain);
        $lineage = [];

        while ($labels !== []) {
            $lineage[] = implode('.', $labels);
            array_shift($labels);
        }

        return $lineage;
    }
}
