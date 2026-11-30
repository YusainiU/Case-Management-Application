<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A one-time migration repository bookkeeping tool for the package migration move.
 *
 * It only changes migration names after verifying the legacy migration was
 * already recorded as run. It never runs schema alterations.
 */
class ReconcilePackageMigrationHistory extends Command
{
    protected $signature = 'migrations:reconcile-packages {--apply : Write changes after reviewing a dry run} {--confirm-database= : Exact target database name} {--reference= : Clean MySQL reference database} {--backup= : Absolute path to verified SQL gzip backup}';

    protected $description = 'Reconcile legacy published migration names with package-owned migrations';

    public function handle(): int
    {
        if (! Schema::hasTable('migrations')) {
            $this->error('No migrations repository exists. Run migrate normally for a new installation.');

            return self::FAILURE;
        }

        $prefixes = [
            'engineer_management' => '2026_01_01_000100_create_engineer_management_table',
            'skills' => '2026_01_01_000101_create_skills_table',
            'engineer_skills' => '2026_01_01_000102_create_engineer_skills_table',
            'certificate' => '2026_01_01_000103_create_certificate_table',
            'engineer_certification' => '2026_01_01_000104_create_engineer_certification_table',
            'users_details' => '2026_01_01_000010_create_users_details_table',
            'users_statuses' => '2026_01_01_000011_create_users_statuses_table',
            'identification' => '2026_01_01_000012_add_identification_field_to_user_details_table',
        ];

        $aliases = [
            '2025_12_22_104411_create_engineer_management_table' => $prefixes['engineer_management'],
            '2025_12_22_104412_create_skills_table' => $prefixes['skills'],
            '2025_12_22_104413_create_engineer_skills_table' => $prefixes['engineer_skills'],
            '2025_12_22_104414_create_certificate_table' => $prefixes['certificate'],
            '2025_12_22_104415_create_engineer_certification_table' => $prefixes['engineer_certification'],
            '2026_10_21_185127_create_engineer_management_table' => $prefixes['engineer_management'],
            '2026_10_21_185128_create_skills_table' => $prefixes['skills'],
            '2026_10_21_185129_create_engineer_skills_table' => $prefixes['engineer_skills'],
            '2026_10_21_185130_create_certificate_table' => $prefixes['certificate'],
            '2026_10_21_185131_create_engineer_certification_table' => $prefixes['engineer_certification'],
            '2026_02_18_154847_create_users_details_table' => $prefixes['users_details'],
            '2026_02_18_154847_create_users_statuses_table' => $prefixes['users_statuses'],
            '2026_06_04_114436_add_identification_field_to_user_details_table' => $prefixes['identification'],
            '2026_04_25_114437_add_active_to_product_table' => '2026_01_02_000021_add_active_to_products_table',
            '2026_04_27_095825_add_short_description_to_suppliers_table' => '2026_01_02_000022_add_short_description_to_suppliers_table',
            '2026_05_01_113209_create_task_site_visits_table' => '2026_01_02_000023_create_task_site_visits_table',
            '2026_05_01_113634_create_task_logs_table.php' => '2026_01_02_000024_create_task_logs_table',
            '2026_05_21_101917_change_list_of_arrays_to_jsonarrays_table_tickets' => '2026_01_02_000025_convert_ticket_asset_list_to_json',
            '2026_05_26_145824_sla_task_pauses' => '2026_01_02_000026_create_sla_task_pauses_table',
            '2026_06_10_084924_add_response_to_internal_comment_to_table_task_logs.php' => '2026_01_02_000027_add_response_to_internal_comment_to_task_logs_table',
            '2026_06_10_094613_update_response_to_external_comment_on_task_logs_table' => '2026_01_02_000028_remove_response_to_external_comment_from_task_logs_table',
            '2026_06_25_144409_add_first_assignment_to_ticket_table' => '2026_01_02_000029_add_first_assignment_to_tickets_table',
            '2026_06_26_183039_add_remining_to_sla_task_pause_table' => '2026_01_02_000030_add_remaining_to_sla_task_pauses_table',
            '2026_07_01_113119_add_active_to_task_site_visits_table.php' => '2026_01_02_000031_add_active_to_task_site_visits_table',
            '2026_07_02_102916_add_remaining_fix_time_to_sla_task_pause_table.php' => '2026_01_02_000032_add_remaining_fix_time_to_sla_task_pauses_table',
        ];

        // Prefer the original historical aliases when retaining migration batches.
        $aliases['2026_10_13_112210_create_users_details_table'] = $prefixes['users_details'];
        $aliases['2026_10_21_191002_create_engineer_management_table'] = $prefixes['engineer_management'];
        $aliases['2026_10_21_191003_create_skills_table'] = $prefixes['skills'];
        $aliases['2026_10_21_191004_create_engineer_skills_table'] = $prefixes['engineer_skills'];
        $aliases['2026_10_21_191005_create_certificate_table'] = $prefixes['certificate'];
        $aliases['2026_10_21_191006_create_engineer_certification_table'] = $prefixes['engineer_certification'];

        for ($n = 10; $n <= 33; $n++) {
            $names = [
                10 => 'create_customer_table', 12 => 'create_customer_contact_table',
                13 => 'create_product_table', 14 => 'create_suppliers_table',
                15 => 'create_assets_table', 16 => 'create_service_level_agreements_table',
                17 => 'create_sla_applications_table', 18 => 'create_ticket_table',
                19 => 'create_sla_tasks_table', 20 => 'add_active_and_portal_access_to_customer_contact_table',
                21 => 'add_active_to_product_table', 22 => 'add_short_description_to_supplier_table',
                23 => 'create_task_site_visits_table', 24 => 'create_task_logs_table',
                25 => 'change_list_of_arrays_to_jsonarrays_table_tickets', 26 => 'sla_task_pauses',
                27 => 'add_response_to_internal_comment_to_table_task_logs.php',
                28 => 'update_response_to_external_comment_on_task_logs_table',
                29 => 'add_first_assignment_to_ticket_table', 30 => 'add_remaining_to_task_pauses_table',
                31 => 'add_active_to_task_site_visits_table.php',
                32 => 'add_remaining_fix_time_to_sla_task_pause_table.php',
                33 => 'add_visible_to_external_to_task_logs_table',
            ];
            $targets = [
                10 => 'create_customers_table', 12 => 'create_customer_contacts_table',
                13 => 'create_products_table', 14 => 'create_suppliers_table',
                15 => 'create_assets_table', 16 => 'create_service_level_agreements_table',
                17 => 'create_sla_applications_table', 18 => 'create_tickets_table',
                19 => 'create_sla_tasks_table', 20 => 'add_active_and_portal_access_to_customer_contacts_table',
                21 => 'add_active_to_products_table', 22 => 'add_short_description_to_suppliers_table',
                23 => 'create_task_site_visits_table', 24 => 'create_task_logs_table',
                25 => 'convert_ticket_asset_list_to_json', 26 => 'create_sla_task_pauses_table',
                27 => 'add_response_to_internal_comment_to_task_logs_table',
                28 => 'remove_response_to_external_comment_from_task_logs_table',
                29 => 'add_first_assignment_to_tickets_table', 30 => 'add_remaining_to_sla_task_pauses_table',
                31 => 'add_active_to_task_site_visits_table',
                32 => 'add_remaining_fix_time_to_sla_task_pauses_table',
                33 => 'add_visible_to_external_to_task_logs_table',
            ];
            if (isset($names[$n])) {
                $aliases[$n.'_'.$names[$n]] = '2026_01_02_'.str_pad((string) $n, 6, '0', STR_PAD_LEFT).'_'.$targets[$n];
            }
        }

        $aliases['33_create_stock_requests_table'] = '2026_01_03_000033_create_stock_requests_table';
        $aliases['34_create_stock_request_updates_table'] = '2026_01_03_000034_create_stock_request_updates_table';
        $aliases['2026_08_13_100839_uploaded_files'] = '2026_08_13_100839_create_uploaded_files_table';
        $aliases['2026_08_01_192629_notifications'] = '2026_08_01_192629_create_notifications_table';
        $aliases['2026_08_02_102106_notification_recipients'] = '2026_08_02_102106_create_notification_recipients_table';
        $aliases['2026_08_02_102341_notification_attempts'] = '2026_08_02_102341_create_notification_attempts_table';
        $aliases['2026_08_03_135227_notification_attachments'] = '2026_08_03_135227_create_notification_attachments_table';

        // Laravel records migration basenames without the PHP extension.
        // Retain the original aliases for legacy repositories that include it.
        foreach ($aliases as $legacy => $target) {
            if (str_ends_with($legacy, '.php')) {
                $aliases[substr($legacy, 0, -4)] = $target;
            }
        }

        $recorded = DB::table('migrations')->pluck('migration')->all();
        $recordedSet = array_fill_keys($recorded, true);
        $changes = [];
        $legacyDuplicates = [];
        $byTarget = [];
        foreach ($aliases as $legacy => $target) {
            if (! isset($recordedSet[$legacy])) {
                continue;
            }
            $byTarget[$target][] = $legacy;
        }

        foreach ($byTarget as $target => $legacyNames) {
            if (isset($recordedSet[$target])) {
                $legacyDuplicates = array_merge($legacyDuplicates, $legacyNames);
                continue;
            }
            $winner = array_shift($legacyNames);
            $changes[$winner] = $target;
            $legacyDuplicates = array_merge($legacyDuplicates, $legacyNames);
        }

        foreach ($changes as $old => $new) {
            $this->line($old.' => '.$new);
        }
        foreach ($legacyDuplicates as $old) {
            $this->warn('Remove redundant migration history entry: '.$old);
        }
        if ($changes === [] && $legacyDuplicates === []) {
            $this->info('No historical migration names need reconciliation.');
            return self::SUCCESS;
        }
        if (! $this->option('apply')) {
            $this->warn('Dry run only. Back up the database and inspect the plan before --apply.');
            return self::SUCCESS;
        }
        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        if ($this->option('confirm-database') !== $database) {
            $this->error('Explicit --confirm-database matching the active database is required.');
            return self::FAILURE;
        }

        $files = array_keys(app('migrator')->getMigrationFiles(array_merge(
            [database_path('migrations')], app('migrator')->paths()
        )));
        $projected = array_values(array_diff($recorded, array_keys($changes), $legacyDuplicates));
        $projected = array_merge($projected, array_values($changes));
        if (! $files || array_diff($files, $projected) || array_diff($projected, $files)
            || count($projected) !== count(array_unique($projected))
            || count($recorded) !== count(array_unique($recorded))) {
            $this->error('Unrecognised, missing or duplicate migration history. No changes made.');
            return self::FAILURE;
        }

        $backup = $this->option('backup');
        if (! is_string($backup) || ! str_starts_with($backup, DIRECTORY_SEPARATOR)
            || ! is_file($backup) || ! is_readable($backup)
            || ! str_starts_with(basename($backup), $database.'-')
            || ! str_ends_with($backup, '.sql.gz')
            || ! is_readable($backup.'.sha256')) {
            $this->error('Supply a readable database backup and checksum using --backup.');
            return self::FAILURE;
        }
        $checksum = trim((string) file_get_contents($backup.'.sha256'));
        $digest = hash_file('sha256', $backup);
        if (! preg_match('/^([a-f0-9]{64})\\s+(.+)$/D', $checksum, $match)
            || $match[2] !== basename($backup) || ! is_string($digest)
            || ! hash_equals($match[1], $digest)) {
            $this->error('Backup checksum verification failed.');
            return self::FAILURE;
        }
        if ($this->call('migrations:verify-packages', ['--reference' => $this->option('reference')]) !== self::SUCCESS) {
            $this->error('Schema verification failed. No changes made.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($changes, $legacyDuplicates, $recorded): void {
            $current = DB::table('migrations')->lockForUpdate()->pluck('migration')->all();
            sort($current);
            sort($recorded);
            if ($current !== $recorded) {
                throw new \RuntimeException('Migration history changed during verification.');
            }
            foreach ($changes as $old => $new) {
                DB::table('migrations')->where('migration', $old)->update(['migration' => $new]);
            }
            foreach ($legacyDuplicates as $old) {
                DB::table('migrations')->where('migration', $old)->delete();
            }
        });
        $this->info('Migration history reconciled. Verify with php artisan migrate:status.');
        return self::SUCCESS;
    }
}
