<?php

namespace Webkul\Tenant\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Tenant\Models\Tenant;

class VerifyMigration extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'tenant:verify-migration
                           {--tenant-id=1 : ID of the tenant to verify}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify multi-tenant migration';

    /**
     * Tables to verify.
     *
     * @var array
     */
    protected $tables = [
        'users',
        'leads',
        'persons',
        'organizations',
        'activities',
        'emails',
        'products',
        'quotes',
        'tags',
        'roles',
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenantId = $this->option('tenant-id');
        $tenant = Tenant::find($tenantId);

        if (!$tenant) {
            $this->error("Tenant with ID {$tenantId} not found!");

            return 1;
        }

        $this->info("Verifying migration for tenant: {$tenant->name}\n");

        $issues = [];

        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            // Check for records without tenant_id
            $orphaned = DB::table($table)
                ->whereNull('tenant_id')
                ->count();

            if ($orphaned > 0) {
                $issues[] = "Table $table has $orphaned records without tenant_id";
            }

            // Check records assigned to this tenant
            $assigned = DB::table($table)
                ->where('tenant_id', $tenantId)
                ->count();

            $this->info("✓ $table: $assigned records assigned");
        }

        if (!empty($issues)) {
            $this->newLine();
            $this->error('Issues found:');
            foreach ($issues as $issue) {
                $this->error("  - $issue");
            }

            return 1;
        }

        $this->newLine();
        $this->info('✓ Migration verification successful!');

        return 0;
    }
}
