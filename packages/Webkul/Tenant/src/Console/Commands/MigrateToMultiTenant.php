<?php

namespace Webkul\Tenant\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantUsage;

class MigrateToMultiTenant extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'tenant:migrate-existing
                           {--tenant-id=1 : ID of the default tenant}
                           {--batch-size=1000 : Records to process per batch}
                           {--dry-run : Show changes without executing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate existing single-tenant data to multi-tenant';

    /**
     * Tables to migrate.
     *
     * @var array
     */
    protected $tables = [
        'users',
        'roles',
        'groups',
        'leads',
        'lead_sources',
        'lead_types',
        'lead_stages',
        'lead_pipelines',
        'lead_pipeline_stages',
        'persons',
        'organizations',
        'activities',
        'activity_files',
        'activity_participants',
        'emails',
        'email_attachments',
        'products',
        'product_inventories',
        'quotes',
        'quote_items',
        'tags',
        'support_tickets',
        'support_ticket_replies',
        'support_slas',
        'kb_articles',
        'kb_categories',
        'attributes',
        'attribute_options',
        'attribute_values',
        'saved_filters',
        'email_templates',
        'workflows',
        'webhooks',
        'marketing_events',
        'marketing_campaigns',
        'email_campaigns',
        'email_campaign_recipients',
        'warehouses',
        'warehouse_locations',
        'ai_insights',
        'copilot_conversations',
        'copilot_messages',
        'chat_channels',
        'chat_channel_members',
        'chat_messages',
        'user_mentions',
        'notifications',
        'integrations',
        'integration_logs',
        'imports',
        'import_batches',
        'portal_access'
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenantId = $this->option('tenant-id');
        $batchSize = (int) $this->option('batch-size');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        // Verify tenant exists
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant with ID {$tenantId} not found!");

            return 1;
        }

        $this->info("Migrating data to tenant: {$tenant->name} (ID: {$tenant->id})");

        // Confirm
        if (!$this->confirm('This will modify database records. Continue?', true)) {
            $this->info('Migration cancelled.');

            return 0;
        }

        // Run migration
        $this->migrateData($tenantId, $batchSize, $dryRun);

        // Update usage statistics
        $this->updateUsageStatistics($tenantId, $dryRun);

        $this->info('Migration completed successfully!');

        return 0;
    }

    /**
     * Migrate data to tenant.
     *
     * @param  int  $tenantId
     * @param  int  $batchSize
     * @param  bool  $dryRun
     * @return void
     */
    protected function migrateData($tenantId, $batchSize, $dryRun)
    {
        $this->info('Starting data migration...');

        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table)) {
                $this->comment("Skipping $table (table doesn't exist)");
                continue;
            }

            if (!Schema::hasColumn($table, 'tenant_id')) {
                $this->comment("Skipping $table (tenant_id column doesn't exist)");
                continue;
            }

            $this->info("Processing table: $table");

            // Count records to migrate
            $totalRecords = DB::table($table)
                ->whereNull('tenant_id')
                ->count();

            if ($totalRecords === 0) {
                $this->comment("  No records to migrate in $table");
                continue;
            }

            $this->info("  Migrating $totalRecords records...");

            // Migrate in batches
            $migrated = 0;
            while (true) {
                $records = DB::table($table)
                    ->whereNull('tenant_id')
                    ->limit($batchSize)
                    ->get();

                if ($records->isEmpty()) {
                    break;
                }

                foreach ($records as $record) {
                    if (!$dryRun) {
                        DB::table($table)
                            ->where('id', $record->id)
                            ->update(['tenant_id' => $tenantId]);
                    }

                    $migrated++;
                }

                $progress = ($migrated / $totalRecords) * 100;
                $this->output->write("\r  Progress: ".number_format($progress, 2).'%');
            }

            $this->newLine();
            $this->info("  ✓ Migrated $migrated records from $table");
        }
    }

    /**
     * Update usage statistics.
     *
     * @param  int  $tenantId
     * @param  bool  $dryRun
     * @return void
     */
    protected function updateUsageStatistics($tenantId, $dryRun)
    {
        $this->info('Updating usage statistics...');

        $tenant = Tenant::find($tenantId);

        if (!$dryRun) {
            $usage = $tenant->usage ?? new TenantUsage();
            $usage->tenant_id = $tenantId;
            $usage->users_count = DB::table('users')->where('tenant_id', $tenantId)->count();
            $usage->contacts_count = DB::table('persons')->where('tenant_id', $tenantId)->count();
            $usage->leads_count = DB::table('leads')->where('tenant_id', $tenantId)->count();
            $usage->activities_count = DB::table('activities')->where('tenant_id', $tenantId)->count();
            $usage->storage_used_mb = $this->calculateStorageUsage($tenantId);
            $usage->last_calculated_at = now();
            $usage->save();
        }

        $this->info('✓ Usage statistics updated');
    }

    /**
     * Calculate storage usage for tenant.
     *
     * @param  int  $tenantId
     * @return float
     */
    protected function calculateStorageUsage($tenantId)
    {
        $storagePath = storage_path('app');
        $tenantPath = $storagePath.'/tenants/'.$tenantId;

        if (!is_dir($tenantPath)) {
            return 0;
        }

        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tenantPath)) as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return round($size / 1024 / 1024, 2); // Convert to MB
    }
}
