<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Database\Migrations\Migrator;
use Tests\TestCase;

class CheckDeploymentMigrationsTest extends TestCase
{
    public function test_exact_history_is_required(): void
    {
        $cases = [
            [['a', 'b'], true, 0],
            [['a'], true, 1],
            [['a', 'b', 'legacy'], true, 1],
            [['a', 'b', 'b'], true, 1],
            [[], false, 1],
        ];

        foreach ($cases as [$ran, $exists, $exit]) {
            $repository = \Mockery::mock(MigrationRepositoryInterface::class);
            $repository->shouldReceive('repositoryExists')->once()->andReturn($exists);
            $migrator = \Mockery::mock(Migrator::class);
            $migrator->shouldReceive('getRepository')->once()->andReturn($repository);
            if ($exists) {
                $repository->shouldReceive('getRan')->once()->andReturn($ran);
                $migrator->shouldReceive('paths')->once()->andReturn([]);
                $migrator->shouldReceive('getMigrationFiles')->once()->andReturn(['a' => 'a.php', 'b' => 'b.php']);
            }
            $this->app->instance('migrator', $migrator);
            $this->artisan('migrations:check-deployment')->assertExitCode($exit);
        }
    }
}
