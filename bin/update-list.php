<?php

declare(strict_types=1);

/*
 * Refreshes resources/lists/domains.txt. Writes nothing and exits with 1 when
 * the new list looks wrong. Optional arguments: source, then target.
 */

const SOURCE = 'https://raw.githubusercontent.com/disposable-email-domains/disposable-email-domains/main/disposable_email_blocklist.conf';
const TARGET = __DIR__.'/../resources/lists/domains.txt';
const MAX_SHRINK = 0.9;

function abort(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

/**
 * @return list<string>
 */
function readDomains(string $path): array
{
    $contents = file_get_contents($path);

    if ($contents === false) {
        abort("Unable to read {$path}.");
    }

    $domains = array_map(static fn (string $line): string => strtolower(trim($line)), explode("\n", $contents));
    $domains = array_filter($domains, static fn (string $line): bool => $line !== '' && ! str_starts_with($line, '#'));
    $domains = array_values(array_unique($domains));
    sort($domains, SORT_STRING);

    return $domains;
}

$target = $argv[2] ?? TARGET;
$current = readDomains($target);
$next = readDomains($argv[1] ?? SOURCE);

$malformed = preg_grep('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/', $next, PREG_GREP_INVERT) ?: [];

if ($malformed !== []) {
    abort('Malformed entries: '.implode(', ', array_slice($malformed, 0, 10)));
}

// A listed parent (appleid.com) would refuse a protected subdomain too.
$refused = array_filter(
    readDomains(__DIR__.'/protected-domains.txt'),
    static function (string $domain) use ($next): bool {
        $labels = explode('.', $domain);

        while (count($labels) > 1) {
            if (in_array(implode('.', $labels), $next, true)) {
                return true;
            }

            array_shift($labels);
        }

        return false;
    },
);

if ($refused !== []) {
    abort('Common providers would be refused: '.implode(', ', $refused));
}

if (count($next) < count($current) * MAX_SHRINK) {
    abort(sprintf('The list shrank from %d to %d domains.', count($current), count($next)));
}

file_put_contents($target, implode("\n", $next)."\n");

printf(
    "%d domains, %d added, %d removed.\n",
    count($next),
    count(array_diff($next, $current)),
    count(array_diff($current, $next)),
);
