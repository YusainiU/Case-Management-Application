<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Throwable;

class CheckDeploymentMigrations extends Command
{
    protected $signature = 'migrations:check-deployment';
    protected $description = 'Require exact agreement between migration files and database history';

    public function handle(): int
    {
        try {
            $migrator = app('migrator');
            $repository = $migrator->getRepository();
            if (! $repository->repositoryExists()) {
                $this->error('Migration repository missing.');
                return self::FAILURE;
            }

            $files = array_keys($migrator->getMigrationFiles(array_merge(
                [database_path('migrations')], $migrator->paths()
            )));
            $ran = $repository->getRan();
            $pending = array_diff($files, $ran);
            $unknown = array_diff($ran, $files);
            $duplicates = array_filter(array_count_values($ran), fn ($count) => $count > 1);

            foreach ($pending as $name) {
                $this->error("Pending: {$name}");
            }
            foreach ($unknown as $name) {
                $this->error("Unknown history: {$name}");
            }
            foreach ($duplicates as $name => $count) {
                $this->error("Duplicate history: {$name} ({$count})");
            }
            if (! $files || $pending || $unknown || $duplicates) {
                $this->error('Deployment blocked. Review migration history before activation.');
                return self::FAILURE;
            }

            $this->info('Deployment migration check passed: '.count($files).' migrations.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Deployment migration check failed: '.$e::class);
            return self::FAILURE;
        }
    }
}
