<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class VerifyPackageMigrationSchema extends Command
{
    protected $signature = 'migrations:verify-packages {--reference= : Separate clean MySQL database on the same server}';

    protected $description = 'Compare the current database schema against a clean migrated reference database';

    public function handle(): int
    {
        $reference = $this->option('reference');
        $current = DB::connection();
        $config = $current->getConfig();

        if ($current->getDriverName() !== 'mysql' || ! is_string($reference)
            || ! preg_match('/^[a-zA-Z0-9_]+$/D', $reference)
            || strcasecmp($reference, $current->getDatabaseName()) === 0) {
            $this->error('Supply a separate MySQL reference database using --reference.');
            return self::FAILURE;
        }

        $name = 'package_schema_reference';
        if (config('database.connections.'.$name) !== null) {
            $this->error('Reserved reference connection already exists.');
            return self::FAILURE;
        }

        // Do not allow a connection URL to override the reference database.
        unset($config['url'], $config['read'], $config['write']);
        $config['database'] = $reference;
        config(['database.connections.'.$name => $config]);

        try {
            $other = DB::connection($name);
            $actual = $current->getSchemaBuilder();
            $expected = $other->getSchemaBuilder();
            if (! $expected->hasTable('migrations')) {
                $this->error('Reference database has no migration repository.');
                return self::FAILURE;
            }

            $files = app('migrator')->getMigrationFiles(array_merge(
                [database_path('migrations')], app('migrator')->paths()
            ));
            $ran = $other->table('migrations')->pluck('migration')->all();
            if (array_diff(array_keys($files), $ran) || array_diff($ran, array_keys($files))) {
                $this->error('Reference migration history does not match the current migration files.');
                return self::FAILURE;
            }

            $tables = fn ($schema, $database) => array_values(array_filter(
                array_unique(array_column($schema->getTables($database), 'name')),
                fn ($table) => $table !== 'migrations'
            ));
            $actualTables = $tables($actual, $current->getDatabaseName());
            $expectedTables = $tables($expected, $other->getDatabaseName());
            $issues = 0;
            foreach (array_diff($expectedTables, $actualTables) as $table) {
                $this->error("Missing table: {$table}");
                $issues++;
            }
            foreach (array_diff($actualTables, $expectedTables) as $table) {
                $this->error("Unexpected table: {$table}");
                $issues++;
            }
            foreach (array_intersect($expectedTables, $actualTables) as $table) {
                foreach (['getColumns', 'getIndexes', 'getForeignKeys'] as $method) {
                    $left = $this->normalise($actual->{$method}($table), $current->getDatabaseName());
                    $right = $this->normalise($expected->{$method}($table), $other->getDatabaseName());
                    if ($left !== $right) {
                        $this->error("Schema mismatch: {$table} ({$method})");
                        foreach (array_diff(array_keys($right), array_keys($left)) as $key) {
                            $this->line("  Missing: {$key}");
                        }
                        foreach (array_diff(array_keys($left), array_keys($right)) as $key) {
                            $this->line("  Unexpected: {$key}");
                        }
                        foreach (array_intersect(array_keys($left), array_keys($right)) as $key) {
                            if ($left[$key] !== $right[$key]) {
                                $this->line("  Different: {$key}");
                                $this->line('    Current: '.json_encode($left[$key]));
                                $this->line('    Reference: '.json_encode($right[$key]));
                            }
                        }
                        $issues++;
                    }
                }
            }
            if ($issues > 0) {
                $this->error("Verification failed: {$issues} schema differences.");
                return self::FAILURE;
            }
            $this->info('Schema comparison passed. No database changes performed.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Schema verification could not complete: '.$e::class);
            return self::FAILURE;
        } finally {
            DB::purge($name);
            config(['database.connections.'.$name => null]);
        }
    }

    private function normalise(array $items, string $database): array
    {
        $result = [];
        foreach ($items as $item) {
            if (isset($item['foreign_schema']) && $item['foreign_schema'] === $database) {
                $item['foreign_schema'] = null;
            }
            ksort($item);
            $result[$item['name']] = $item;
        }
        ksort($result);
        return $result;
    }
}
