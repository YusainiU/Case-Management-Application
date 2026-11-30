<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReconcilePackageMigrationHistoryTest extends TestCase
{
    public function test_legacy_aliases_are_reconciled_without_schema_changes(): void
    {
        config(['database.connections.reconciliation_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection('reconciliation_test');

        try {
            Schema::create('migrations', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('migration');
                $table->integer('batch');
            });

            $groups = [
                '2026_01_02_000027_add_response_to_internal_comment_to_task_logs_table' => [
                    '2026_06_10_084924_add_response_to_internal_comment_to_table_task_logs',
                    '27_add_response_to_internal_comment_to_table_task_logs',
                ],
                '2026_01_02_000031_add_active_to_task_site_visits_table' => [
                    '2026_07_01_113119_add_active_to_task_site_visits_table',
                    '31_add_active_to_task_site_visits_table',
                ],
                '2026_01_02_000032_add_remaining_fix_time_to_sla_task_pauses_table' => [
                    '2026_07_02_102916_add_remaining_fix_time_to_sla_task_pause_table',
                    '32_add_remaining_fix_time_to_sla_task_pause_table',
                ],
                '2026_01_02_000024_create_task_logs_table' => [
                    '2026_05_01_113634_create_task_logs_table',
                    '24_create_task_logs_table',
                ],
                '2026_01_01_000010_create_users_details_table' => [
                    '2026_02_18_154847_create_users_details_table',
                    '2026_10_13_112210_create_users_details_table',
                ],
                '2026_01_01_000100_create_engineer_management_table' => [
                    '2025_12_22_104411_create_engineer_management_table',
                    '2026_10_21_185127_create_engineer_management_table',
                    '2026_10_21_191002_create_engineer_management_table',
                ],
                '2026_01_01_000101_create_skills_table' => [
                    '2025_12_22_104412_create_skills_table',
                    '2026_10_21_185128_create_skills_table',
                    '2026_10_21_191003_create_skills_table',
                ],
                '2026_01_01_000102_create_engineer_skills_table' => [
                    '2025_12_22_104413_create_engineer_skills_table',
                    '2026_10_21_185129_create_engineer_skills_table',
                    '2026_10_21_191004_create_engineer_skills_table',
                ],
                '2026_01_01_000103_create_certificate_table' => [
                    '2025_12_22_104414_create_certificate_table',
                    '2026_10_21_185130_create_certificate_table',
                    '2026_10_21_191005_create_certificate_table',
                ],
                '2026_01_01_000104_create_engineer_certification_table' => [
                    '2025_12_22_104415_create_engineer_certification_table',
                    '2026_10_21_185131_create_engineer_certification_table',
                    '2026_10_21_191006_create_engineer_certification_table',
                ],
            ];

            foreach ($groups as $aliases) {
                foreach ($aliases as $alias) {
                    DB::table('migrations')->insert(['migration' => $alias, 'batch' => str_starts_with($alias, '2026_10_13') ? 15 : (str_starts_with($alias, '2026_10_21') ? 16 : 1)]);
                }
            }
            DB::table('migrations')->insert(['migration' => 'unrelated_migration', 'batch' => 2]);
            $before = DB::table('migrations')->orderBy('id')->get()->toArray();

            $this->artisan('migrations:reconcile-packages')->assertExitCode(0);
            $this->assertEquals($before, DB::table('migrations')->orderBy('id')->get()->toArray());

            $this->artisan('migrations:reconcile-packages', ['--apply' => true])->assertExitCode(1);
            $this->assertEquals($before, DB::table('migrations')->orderBy('id')->get()->toArray());

            $migrator = \Mockery::mock(\Illuminate\Database\Migrations\Migrator::class);
            $migrator->shouldReceive('paths')->andReturn([]);
            $migrator->shouldReceive('getMigrationFiles')->andReturn(array_fill_keys(
                [...array_keys($groups), 'unrelated_migration'], 'fixture.php'
            ));
            $this->app->instance('migrator', $migrator);
            $this->artisan('migrations:reconcile-packages', [
                '--apply' => true, '--confirm-database' => ':memory:',
            ])->assertExitCode(1);
            $this->assertEquals($before, DB::table('migrations')->orderBy('id')->get()->toArray());

            DB::table('migrations')->insert(['migration' => 'unknown_production_migration', 'batch' => 19]);
            $unknownBefore = DB::table('migrations')->orderBy('id')->get()->toArray();
            $this->artisan('migrations:reconcile-packages', [
                '--apply' => true, '--confirm-database' => ':memory:',
            ])->expectsOutput('Unrecognised, missing or duplicate migration history. No changes made.')->assertExitCode(1);
            $this->assertEquals($unknownBefore, DB::table('migrations')->orderBy('id')->get()->toArray());
            DB::table('migrations')->where('migration', 'unknown_production_migration')->delete();

            // Exercise bookkeeping with a mocked schema verifier, not a real MySQL backup.
            $dir = sys_get_temp_dir().'/reconcile-'.bin2hex(random_bytes(8));
            mkdir($dir, 0700);
            $backup = $dir.'/:memory:-fixture.sql.gz';
            file_put_contents($backup, gzencode('fixture'));
            file_put_contents($backup.'.sha256', hash_file('sha256', $backup).'  '.basename($backup));
            $this->app[\Illuminate\Contracts\Console\Kernel::class]->registerCommand(
                new class extends \Illuminate\Console\Command {
                    protected $signature = 'migrations:verify-packages {--reference=}';
                    public function handle(): int { return self::SUCCESS; }
                }
            );
            try {
                $this->artisan('migrations:reconcile-packages', [
                    '--apply' => true, '--confirm-database' => ':memory:',
                    '--reference' => 'fixture', '--backup' => $backup,
                ])->assertExitCode(0);
            } finally {
                unlink($backup.'.sha256');
                unlink($backup);
                rmdir($dir);
            }
            $this->assertEqualsCanonicalizing(
                [...array_keys($groups), 'unrelated_migration'],
                DB::table('migrations')->pluck('migration')->all()
            );
            $this->assertSame(10, DB::table('migrations')->where('batch', 1)->count());
            $this->assertSame(0, DB::table('migrations')->whereIn('batch', [15, 16])->count());
            $this->assertSame(1, DB::table('migrations')->where('batch', 2)->count());
            $this->assertFalse(Schema::hasTable('task_logs'));

            $after = DB::table('migrations')->orderBy('id')->get()->toArray();
            $this->artisan('migrations:reconcile-packages', ['--apply' => true])->assertExitCode(0);
            $this->assertEquals($after, DB::table('migrations')->orderBy('id')->get()->toArray());
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('reconciliation_test');
        }
    }
}
