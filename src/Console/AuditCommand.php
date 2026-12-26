<?php

declare(strict_types=1);

namespace MltStephane\ThrowawayEmail\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use MltStephane\ThrowawayEmail\Detector;

final class AuditCommand extends Command
{
    protected $signature = 'throwaway:audit
        {--model= : Model to read, the auth user model by default}
        {--column=email : Attribute holding the address}
        {--json : Print JSON only}';

    protected $description = 'List the existing records that use a throwaway address (read-only)';

    public function handle(Detector $detector): int
    {
        $class = $this->option('model') ?? config('auth.providers.users.model');
        $column = $this->option('column');

        if (! is_string($class) || ! is_subclass_of($class, Model::class) || ! is_string($column)) {
            $this->components->error('The --model option must be an Eloquent model class.');

            return self::INVALID;
        }

        $checked = 0;
        $found = [];

        // Read through the model, so encrypted casts work.
        foreach ($class::query()->lazyById() as $record) {
            if (! $record->hasAttribute($column)) {
                $this->components->error("[{$class}] has no [{$column}] attribute.");

                return self::INVALID;
            }

            $email = $record->getAttribute($column);
            $checked++;

            if (! is_string($email)) {
                continue;
            }

            $verdict = $detector->check($email);

            if ($verdict->throwaway) {
                $found[] = ['key' => $record->getKey(), 'domain' => $verdict->domain, 'matched' => $verdict->matched];
            }
        }

        if ($this->option('json')) {
            $this->line(json_encode(
                ['model' => $class, 'checked' => $checked, 'throwaway' => count($found), 'records' => $found],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            ));

            return self::SUCCESS;
        }

        if ($found !== []) {
            $this->table(['Key', 'Domain', 'Matched'], $found);
        }

        $this->components->info(sprintf('%d throwaway out of %d records.', count($found), $checked));

        return self::SUCCESS;
    }
}
