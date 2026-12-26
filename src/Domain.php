<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

final class Domain
{
    /** Longest name DNS can resolve. */
    private const int MAX_LENGTH = 253;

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
        // Spaces, control characters and the brackets of a domain literal; then full stops of other scripts.
        $domain = preg_replace('/[\s\p{Cc}\[\]]+/u', '', $domain) ?? '';
        $domain = trim(str_replace(['。', '．', '｡'], '.', $domain), '.');

        if (preg_match('/[^\x00-\x7F]/', $domain) === 1) {
            $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46)
                ?: (string) preg_replace('/[^\x00-\x7F]+/', '', $domain);
        }

        $domain = strtolower($domain);

        if (strlen($domain) > self::MAX_LENGTH) {
            return null;
        }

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
