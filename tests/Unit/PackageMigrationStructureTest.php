<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class PackageMigrationStructureTest extends TestCase
{
    public function test_all_migrations_use_standard_unique_laravel_filenames(): void
    {
        $root = dirname(__DIR__, 2);
        $paths = [[$root.'/database/migrations', 'app']];
        foreach (glob($root.'/packages/Simplydigital/*/database/migrations', GLOB_ONLYDIR) ?: [] as $dir) {
            $paths[] = [$dir, basename(dirname(dirname($dir)))];
        }

        $seen = [];
        foreach ($paths as [$directory, $owner]) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)) as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $name = $file->getFilename();
                $this->assertMatchesRegularExpression(
                    '/^\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+\.php$/',
                    $name,
                    "Invalid migration filename in {$owner}: {$name}"
                );
                $this->assertArrayNotHasKey($name, $seen, "Duplicate migration name: {$name}");
                $seen[$name] = $file->getPathname();
            }
        }

        $this->assertNotEmpty($seen);
    }

    public function test_each_first_party_package_loads_migrations_directly(): void
    {
        $root = dirname(__DIR__, 2);
        $providers = [
            'CaseManagement' => 'src/Provider/CaseManagementServiceProvider.php',
            'EngineerManagement' => 'src/Provider/EngineerManagementServiceProvider.php',
            'UserManagement' => 'src/Provider/UserManagementServiceProvider.php',
            'StockManagement' => 'src/Providers/StockManagementServiceProvider.php',
            'AIManagement' => 'src/Providers/AIManagementServiceProvider.php',
            'EventPlannerManagement' => 'src/Provider/EventPlannerManagementServiceProvider.php',
            'Expenses' => 'src/Providers/ExpensesServiceProvider.php',
            'FileUploadManagement' => 'src/Providers/FileUploadManagementServiceProvider.php',
            'NotificationManagement' => 'src/NotificationManagementServiceProvider.php',
        ];

        foreach ($providers as $package => $path) {
            $provider = file_get_contents($root.'/packages/Simplydigital/'.$package.'/'.$path);
            $this->assertNotFalse($provider, "Missing provider for {$package}");
            $this->assertStringContainsString('loadMigrationsFrom(', $provider);
        }
    }

    public function test_package_migrations_are_not_published_to_application_root(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (glob($root.'/database/migrations/*.php') ?: [] as $file) {
            $name = basename($file);
            $this->assertDoesNotMatchRegularExpression(
                '/_(?:engineer_management|engineer_skills|engineer_certification|users_details|users_statuses|task_logs|task_site_visits|sla_task_pauses|stock_requests|stock_request_updates)_table\.php$/',
                $name
            );
        }
    }
}
