<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Console;

use Illuminate\Console\Command;
use MltStephane\ThrowawayEmail\Detector;

final class CheckCommand extends Command
{
    protected $signature = 'throwaway:check
        {emails* : Addresses or bare domains}
        {--json : Print JSON only}';

    protected $description = 'Tell whether addresses are throwaway, and why (exit code 1 if one is)';

    public function handle(Detector $detector): int
    {
        /** @var list<string> $emails */
        $emails = $this->argument('emails');

        $results = array_map(
            static fn (string $email): array => ['input' => $email, ...$detector->check($email)->toArray()],
            $emails,
        );

        if ($this->option('json')) {
            $this->line(json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(['Input', 'Throwaway', 'Reason', 'Matched'], array_map(
                static fn (array $result): array => [
                    $result['input'],
                    $result['throwaway'] ? 'yes' : 'no',
                    $result['reason'],
                    $result['matched'] ?? '-',
                ],
                $results,
            ));
        }

        return in_array(true, array_column($results, 'throwaway'), true) ? self::FAILURE : self::SUCCESS;
    }
}
