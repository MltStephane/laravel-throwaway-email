<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail;

use RuntimeException;

/**
 * Kept as one string and searched as is: no array of thousands of entries to
 * build on each request, so no cache to warm or clear.
 */
final class DomainList
{
    private ?string $haystack = null;

    public function __construct(private readonly string $path) {}

    public static function bundled(): self
    {
        return new self(dirname(__DIR__).'/resources/lists/domains.txt');
    }

    /**
     * @param  array<array-key, string>  $domains
     */
    public static function of(array $domains): self
    {
        $list = new self('');
        $list->haystack = "\n".implode("\n", $domains)."\n";

        return $list;
    }

    public function contains(string $domain): bool
    {
        return str_contains($this->haystack ??= $this->read(), "\n{$domain}\n");
    }

    private function read(): string
    {
        $contents = file_get_contents($this->path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read the domain list [{$this->path}].");
        }

        return "\n".trim($contents)."\n";
    }
}
