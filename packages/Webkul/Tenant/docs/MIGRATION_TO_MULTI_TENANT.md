# Migrating from Single-Tenant to Multi-Tenant

This guide provides comprehensive instructions for migrating an existing single-tenant Laravel CRM installation to a multi-tenant system.

## Table of Contents

1. [Overview](#overview)
2. [Prerequisites](#prerequisites)
3. [Pre-Migration Checklist](#pre-migration-checklist)
4. [Migration Strategy](#migration-strategy)
5. [Step-by-Step Migration](#step-by-step-migration)
6. [Data Migration Scripts](#data-migration-scripts)
7. [Post-Migration Tasks](#post-migration-tasks)
8. [Testing Checklist](#testing-checklist)
9. [Rollback Procedures](#rollback-procedures)
10. [Troubleshooting](#troubleshooting)

---

## Overview

### What Changes?

When migrating from single-tenant to multi-tenant, the following changes occur:

1. **Database Schema**: All core tables receive a `tenant_id` column
2. **User System**: Existing users become associated with a default tenant
3. **Authentication**: Login becomes tenant-scoped
4. **Data Isolation**: All queries automatically filter by `tenant_id`
5. **Routing**: Tenant identification via domain/subdomain
6. **Configuration**: New tenant-specific settings system

### Migration Approaches

There are two approaches to migration:

#### Approach 1: Convert Existing Installation (Default)
- Convert your current installation into the first/default tenant
- Minimum downtime
- All existing data preserved
- Recommended for most users

#### Approach 2: Fresh Multi-Tenant Installation
- Install multi-tenant version separately
- Migrate data via export/import
- Allows testing before going live
- Recommended for complex customizations

**This guide focuses on Approach 1 (in-place conversion).**

---

## Prerequisites

### System Requirements

- **PHP**: 8.1 or higher
- **MySQL**: 5.7+ or MariaDB 10.3+
- **Laravel**: 10.x
- **Disk Space**: 2x current database size (for backups)
- **Memory**: Minimum 2GB RAM (4GB recommended)

### Required Access

- Database admin privileges (for schema changes)
- SSH access to server
- Ability to run artisan commands
- DNS configuration access
- SSL certificate management access

### Backup Requirements

**CRITICAL**: You MUST create complete backups before starting:

```bash
# Database backup
mysqldump -u [user] -p [database] > backup_$(date +%Y%m%d_%H%M%S).sql

# Application files backup
tar -czf app_files_$(date +%Y%m%d_%H%M%S).tar.gz /path/to/crm

# Storage backup
tar -czf storage_$(date +%Y%m%d_%H%M%S).tar.gz /path/to/crm/storage
```

### Time Requirements

- **Small Installation** (< 1GB database): 2-4 hours
- **Medium Installation** (1-5GB database): 4-8 hours
- **Large Installation** (> 5GB database): 8-16 hours

---

## Pre-Migration Checklist

### 1. Current System Assessment

Run these commands to understand your current installation:

```bash
# Check database size
mysql -u [user] -p -e "
SELECT
    table_name AS 'Table',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = '[your_database]'
ORDER BY (data_length + index_length) DESC;
"

# Count users
mysql -u [user] -p -e "SELECT COUNT(*) FROM users;"

# Check for custom modifications
find . -type f -name "*.php" | xargs grep -l "custom modifications"
```

### 2. Dependency Check

Verify all packages are up to date:

```bash
composer update --no-interaction
composer outdated
```

### 3. Custom Code Audit

Check for code that might conflict with multi-tenancy:

```bash
# Check for hardcoded queries (bypassing Eloquent)
grep -r "DB::" --include="*.php" app/ packages/

# Check for global scopes
grep -r "globalScope" --include="*.php" app/ packages/

# Check for custom authentication
grep -r "Auth::" --include="*.php" app/ packages/
```

### 4. Environment Preparation

Update your `.env` file with required new settings:

```bash
# Add these new variables
TENANT_IDENTIFICATION_STRATEGY=subdomain
TENANT_CENTRAL_DOMAIN=crm.yourdomain.com
TENANT_CENTRAL_DOMAIN_ID=central
TENANT_DATABASE_STRATEGY=single

# Billing (optional, for subscription features)
BILLING_DEFAULT_GATEWAY=stripe
BILLING_STRIPE_KEY=your_key
BILLING_STRIPE_SECRET=your_secret
BILLING_STRIPE_WEBHOOK_SECRET=your_webhook_secret
```

---

## Migration Strategy

### Migration Phases

1. **Phase 1: Preparation** (30-60 minutes)
   - Create backups
   - Install multi-tenancy package
   - Run migrations

2. **Phase 2: Data Migration** (1-4 hours)
   - Create default tenant
   - Assign existing data to default tenant
   - Migrate user records

3. **Phase 3: Configuration** (30-60 minutes)
   - Configure DNS
   - Update web server
   - Set up SSL

4. **Phase 4: Testing** (1-2 hours)
   - Test authentication
   - Test data access
   - Test all features

5. **Phase 5: Go Live** (30 minutes)
   - Enable tenant identification
   - Monitor for issues
   - Create super admin account

### Rollback Strategy

At each phase, maintain ability to rollback:
- Keep database backups until final verification complete
- Document all changes for easy reversal
- Test rollback procedure before starting migration

---

## Step-by-Step Migration

### Step 1: Install Multi-Tenancy Package

```bash
# Install the package
composer require webkul/tenant

# Publish migrations
php artisan vendor:publish --tag=tenant-migrations

# Publish config
php artisan vendor:publish --tag=tenant-config

# Clear cache
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Step 2: Run Database Migrations

Run migrations in batches to monitor progress:

```bash
# Batch 1: Core tenant tables
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_12_000001_create_tenants_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000001_create_tenant_invitations_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000002_create_tenant_settings_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000003_create_tenant_domains_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000004_create_subscription_plans_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000005_create_tenant_subscriptions_table.php
php artisan migrate --path=packages/Webkul/Tenant/src/Database/Migrations/2026_01_16_000006_create_tenant_usage_table.php

# Batch 2: Add tenant_id to all tables
php artisan migrate --path=packages/Webkul/User/src/Database/Migrations/
php artisan migrate --path=packages/Webkul/Lead/src/Database/Migrations/
php artisan migrate --path=packages/Webkul/Contact/src/Database/Migrations/
# ... continue for all packages
```

### Step 3: Create Default Tenant

Use the migration script or create via Tinker:

```php
// Via Tinker
php artisan tinker

>>> use Webkul\Tenant\Models\Tenant;
>>> use Webkul\Tenant\Models\TenantSubscription;
>>> use Webkul\Tenant\Models\SubscriptionPlan;
>>> use Webkul\Tenant\Services\TenantProvisioner;
>>>
>>> // Create default tenant
>>> $tenant = Tenant::create([
...     'name' => 'Default Organization',
...     'subdomain' => 'app',  // or your preferred subdomain
...     'is_active' => true,
...     'settings' => [
...         'branding' => [
...             'company_name' => 'Your Company Name',
...             'locale' => 'en',
...             'timezone' => 'UTC',
...             'currency' => 'USD'
...         ]
...     ]
... ]);
>>>
>>> // Create subscription plan (or get existing)
>>> $plan = SubscriptionPlan::firstOrCreate(
...     ['code' => 'default-plan'],
...     [
...         'name' => 'Default Plan',
...         'description' => 'Default migration plan',
...         'price' => 0,
...         'currency' => 'USD',
...         'billing_interval' => 'monthly',
...         'max_users' => null,  // unlimited
...         'max_contacts' => null,
...         'max_leads' => null,
...         'max_storage_mb' => null,
...         'is_active' => true
...     ]
... );
>>>
>>> // Create subscription
>>> TenantSubscription::create([
...     'tenant_id' => $tenant->id,
...     'plan_id' => $plan->id,
...     'status' => 'active',
...     'starts_at' => now()
... ]);
>>>
>>> echo "Default tenant created with ID: {$tenant->id}\n";
```

### Step 4: Migrate Existing Data

Use the provided data migration scripts (see [Data Migration Scripts](#data-migration-scripts)):

```bash
# Run the migration script
php artisan tenant:migrate-existing --tenant-id=1

# Verify migration
php artisan tenant:verify-migration --tenant-id=1
```

### Step 5: Create Super Admin User

Create or promote a user to super admin:

```bash
# Option 1: Create new super admin
php artisan tinker

>>> use Webkul\User\Models\User;
>>> use Webkul\Tenant\Models\Tenant;
>>>
>>> $superAdmin = User::create([
...     'name' => 'Super Admin',
...     'email' => 'superadmin@yourdomain.com',
...     'password' => bcrypt('your_secure_password'),
...     'tenant_id' => null,  // null = super admin
...     'status' => 'active',
...     'role_id' => 1  // administrator role
... ]);
>>>
>>> echo "Super admin created with ID: {$superAdmin->id}\n";

# Option 2: Promote existing user (if you want to keep current admin)
>>> $user = User::find(1);
>>> $user->tenant_id = null;  // null = super admin
>>> $user->save();
>>>
>>> echo "User {$user->email} is now a super admin\n";
```

### Step 6: Update Web Server Configuration

#### Apache Configuration

```apache
# Before (Single Tenant)
<VirtualHost *:80>
    ServerName crm.example.com
    DocumentRoot /var/www/crm/public
</VirtualHost>

# After (Multi-Tenant)
<VirtualHost *:80>
    ServerName crm.example.com
    ServerAlias *.crm.example.com

    DocumentRoot /var/www/crm/public

    # Redirect to HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName crm.example.com
    ServerAlias *.crm.example.com

    DocumentRoot /var/www/crm/public

    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/crm.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/crm.example.com/privkey.pem

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### Nginx Configuration

```nginx
# Before (Single Tenant)
server {
    listen 80;
    server_name crm.example.com;
    root /var/www/crm/public;
}

# After (Multi-Tenant)
server {
    listen 80;
    server_name crm.example.com *.crm.example.com;

    # Redirect to HTTPS
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name crm.example.com *.crm.example.com;

    root /var/www/crm/public;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/crm.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/crm.example.com/privkey.pem;

    # Add headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Step 7: Configure DNS

Add wildcard DNS record or individual subdomain:

```text
# Option 1: Wildcard DNS (Recommended)
Type: CNAME
Name: *.crm
Value: crm.example.com

# Option 2: Individual Subdomain
Type: CNAME
Name: app.crm
Value: crm.example.com
```

### Step 8: Configure SSL

For wildcard subdomains, you need a wildcard SSL certificate:

```bash
# Using Let's Encrypt with certbot
sudo certbot certonly --manual --preferred-challenges dns \
  -d "*.crm.example.com" \
  -d "crm.example.com"

# Follow the DNS TXT record verification prompts
# Add the TXT records to your DNS configuration
```

### Step 9: Clear Caches and Restart Services

```bash
# Clear all Laravel caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan event:clear

# Re-optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart services
sudo systemctl restart apache2
# or
sudo systemctl restart nginx
sudo systemctl restart php8.1-fpm

# Restart queue workers if using
php artisan queue:restart
```

### Step 10: Update Application Configuration

Update `config/concord.php` to register the Tenant package:

```php
'modules' => [
    // ... existing modules
    'Webkul\Tenant\Providers\ModuleServiceProvider',
],
```

---

## Data Migration Scripts

### Automated Migration Script

Create `app/Commands/MigrateToMultiTenant.php`:

```php
<?php

namespace App\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantUsage;

class MigrateToMultiTenant extends Command
{
    protected $signature = 'tenant:migrate-existing
                           {--tenant-id=1 : ID of the default tenant}
                           {--batch-size=1000 : Records to process per batch}
                           {--dry-run : Show changes without executing}';

    protected $description = 'Migrate existing single-tenant data to multi-tenant';

    protected $tenantId;
    protected $batchSize;
    protected $dryRun;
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

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $this->tenantId = $this->option('tenant-id');
        $this->batchSize = (int) $this->option('batch-size');
        $this->dryRun = $this->option('dry-run');

        if ($this->dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        // Verify tenant exists
        $tenant = Tenant::find($this->tenantId);
        if (!$tenant) {
            $this->error("Tenant with ID {$this->tenantId} not found!");
            return 1;
        }

        $this->info("Migrating data to tenant: {$tenant->name} (ID: {$tenant->id})");

        // Confirm
        if (!$this->confirm('This will modify database records. Continue?', true)) {
            $this->info('Migration cancelled.');
            return 0;
        }

        // Run migration
        $this->migrateData();

        // Update usage statistics
        $this->updateUsageStatistics();

        $this->info('Migration completed successfully!');
        return 0;
    }

    protected function migrateData()
    {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'tenant_id')) {
                $this->comment("Skipping $table (table or column doesn't exist)");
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
                    ->limit($this->batchSize)
                    ->get();

                if ($records->isEmpty()) {
                    break;
                }

                foreach ($records as $record) {
                    if (!$this->dryRun) {
                        DB::table($table)
                            ->where('id', $record->id)
                            ->update(['tenant_id' => $this->tenantId]);
                    }

                    $migrated++;
                }

                $progress = ($migrated / $totalRecords) * 100;
                $this->output->write("\r  Progress: " . number_format($progress, 2) . '%');
            }

            $this->newLine();
            $this->info("  ✓ Migrated $migrated records from $table");
        }
    }

    protected function updateUsageStatistics()
    {
        $this->info('Updating usage statistics...');

        $tenant = Tenant::find($this->tenantId);

        if (!$this->dryRun) {
            $usage = $tenant->usage ?? new TenantUsage();
            $usage->tenant_id = $this->tenantId;
            $usage->users_count = DB::table('users')->where('tenant_id', $this->tenantId)->count();
            $usage->contacts_count = DB::table('persons')->where('tenant_id', $this->tenantId)->count();
            $usage->leads_count = DB::table('leads')->where('tenant_id', $this->tenantId)->count();
            $usage->activities_count = DB::table('activities')->where('tenant_id', $this->tenantId)->count();
            $usage->storage_used_mb = $this->calculateStorageUsage();
            $usage->last_calculated_at = now();
            $usage->save();
        }

        $this->info('✓ Usage statistics updated');
    }

    protected function calculateStorageUsage()
    {
        // Calculate actual storage usage
        $storagePath = storage_path('app');
        $tenantPath = $storagePath . '/tenants/' . $this->tenantId;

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
```

Register the command in `app/Console/Kernel.php`:

```php
protected $commands = [
    \App\Commands\MigrateToMultiTenant::class,
];
```

### Verification Script

Create `app/Commands/VerifyMigration.php`:

```php
<?php

namespace App\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Tenant\Models\Tenant;

class VerifyMigration extends Command
{
    protected $signature = 'tenant:verify-migration
                           {--tenant-id=1 : ID of the tenant to verify}';

    protected $description = 'Verify multi-tenant migration';

    protected $tables = [
        'users', 'leads', 'persons', 'organizations', 'activities'
    ];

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
```

---

## Post-Migration Tasks

### 1. Create Subscription Plans

Set up subscription plans for your tenants:

```bash
php artisan tinker

>>> use Webkul\Tenant\Models\SubscriptionPlan;
>>>
>>> SubscriptionPlan::create([
...     'name' => 'Basic Plan',
...     'code' => 'basic',
...     'description' => 'Basic CRM features',
...     'price' => 29.00,
...     'currency' => 'USD',
...     'billing_interval' => 'monthly',
...     'trial_days' => 14,
...     'max_users' => 5,
...     'max_contacts' => 1000,
...     'max_leads' => 500,
...     'max_storage_mb' => 1024,
...     'is_active' => true
... ]);
```

### 2. Configure Tenant Branding

Set up default branding for your tenant:

```bash
php artisan tinker

>>> use Webkul\Tenant\Services\TenantSettings;
>>>
>>> $settings = app(TenantSettings::class);
>>>
>>> $settings->set('branding.company_name', 'Your Company');
>>> $settings->set('branding.tagline', 'Your Tagline');
>>> $settings->set('branding.primary_color', '#3490dc');
>>> $settings->set('branding.secondary_color', '#ffed4e');
>>> $settings->set('locale', 'en');
>>> $settings->set('timezone', 'America/New_York');
>>> $settings->set('currency', 'USD');
```

### 3. Update Email Configuration

Ensure emails are sent with correct branding:

```php
// In config/mail.php
'from' => [
    'address' => env('MAIL_FROM_ADDRESS', 'noreply@yourdomain.com'),
    'name' => env('MAIL_FROM_NAME', env('TENANT_BRAND_NAME', 'CRM')),
],
```

### 4. Set Up Scheduled Tasks

Add the subscription processing command to your crontab:

```bash
# Add to crontab
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

The scheduling is already configured in `app/Console/Kernel.php`.

### 5. Configure Queue Workers

If using queues for better performance:

```bash
# Install supervisor
sudo apt-get install supervisor

# Create supervisor config
sudo nano /etc/supervisor/conf.d/crm-worker.conf
```

```ini
[program:crm-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/crm/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/crm/storage/logs/worker.log
```

```bash
# Start supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start crm-worker:*
```

---

## Testing Checklist

### Pre-Launch Testing

#### Database Integrity
- [ ] All tables have `tenant_id` column
- [ ] All records are assigned to a tenant
- [ ] No orphaned records (tenant_id = null except super admin)
- [ ] Foreign key constraints working
- [ ] Indexes created and working

#### Authentication
- [ ] Super admin can login via central domain
- [ ] Regular users can login via tenant subdomain
- [ ] Users cannot login across tenant boundaries
- [ ] Session management working correctly
- [ ] Password reset works per tenant

#### Data Access
- [ ] Users only see their tenant's data
- [ ] Cross-tenant access blocked
- [ ] Relationships respect tenant boundaries
- [ ] Export functionality works correctly
- [ ] Search returns only tenant data

#### User Management
- [ ] Creating new users assigns tenant_id
- [ ] User invitations work per tenant
- [ ] Role assignments respect tenant
- [ ] User permissions work correctly

#### Features
- [ ] Leads management works
- [ ] Contacts accessible
- [ ] Activities tracking functional
- [ ] Email sending/receiving works
- [ ] Reports show only tenant data

#### Branding
- [ ] Logo displays correctly
- [ ] Colors applied properly
- [ ] Company name shows in UI
- [ ] Custom domains work (if configured)

#### Performance
- [ ] Page load times acceptable
- [ ] Database queries optimized
- [ ] Caching working
- [ ] Queue jobs processing

### Load Testing

```bash
# Using Apache Bench
ab -n 1000 -c 10 https://app.crm.example.com/

# Or using Laravel's built-in profiling
php artisan tinker
>>> DB::enableQueryLog();
>>> // Run some queries
>>> print_r(DB::getQueryLog());
```

### Security Testing

- [ ] Test SQL injection protection
- [ ] Test XSS protection
- [ ] Test CSRF protection
- [ ] Test session hijacking prevention
- [ ] Test brute force protection

---

## Rollback Procedures

### Emergency Rollback

If critical issues arise, perform emergency rollback:

```bash
# 1. Put site in maintenance mode
php artisan down

# 2. Stop queue workers
php artisan queue:restart

# 3. Restore database backup
mysql -u [user] -p [database] < backup_YYYYMMDD_HHMMSS.sql

# 4. Restore application files (if modified)
tar -xzf app_files_YYYYMMDD_HHMMSS.tar.gz -C /

# 5. Restore storage (if modified)
tar -xzf storage_YYYYMMDD_HHMMSS.tar.gz -C /

# 6. Clear caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# 7. Restart services
sudo systemctl restart apache2
# or
sudo systemctl restart nginx

# 8. Bring site back up
php artisan up
```

### Partial Rollback

If only specific tables need to be rolled back:

```sql
-- Remove tenant_id columns
ALTER TABLE users DROP FOREIGN KEY users_tenant_id_foreign;
ALTER TABLE users DROP COLUMN tenant_id;

-- Repeat for other tables...

-- Drop tenant tables
DROP TABLE IF EXISTS tenant_usage;
DROP TABLE IF EXISTS tenant_subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS tenant_domains;
DROP TABLE IF EXISTS tenant_settings;
DROP TABLE IF EXISTS tenant_invitations;
DROP TABLE IF EXISTS tenants;
```

### Rollback Verification

After rollback, verify:

```bash
# Test application access
curl -I https://crm.example.com

# Test database connectivity
php artisan db:show

# Check logs
tail -f storage/logs/laravel.log
```

---

## Troubleshooting

### Common Issues

#### Issue 1: "Tenant not found" Error

**Symptoms**: All requests show "Tenant not found" error

**Solutions**:
1. Check `config/tenant.php` for correct central domain
2. Verify `TENANT_CENTRAL_DOMAIN` in `.env`
3. Check if tenant record exists in `tenants` table
4. Verify subdomain/domain matching logic

```bash
# Debug tenant identification
php artisan tinker

>>> use Webkul\Tenant\Models\Tenant;
>>> Tenant::where('subdomain', 'app')->first();
>>> // Should return your tenant record
```

#### Issue 2: Cross-Tenant Data Leakage

**Symptoms**: Users can see data from other tenants

**Solutions**:
1. Verify `BelongsToTenant` trait is applied to models
2. Check `TenantScope` is registered
3. Ensure `tenant_id` foreign key constraints exist
4. Verify no raw SQL queries bypass Eloquent

```bash
# Check models have trait
grep -r "BelongsToTenant" packages/Webkul/*/src/Models/

# Should return 47 model files
```

#### Issue 3: Login Not Working

**Symptoms**: Users cannot login after migration

**Solutions**:
1. Check `TenantAwareUserProvider` is configured in `config/auth.php`
2. Verify super admin has `tenant_id = null`
3. Verify regular users have `tenant_id` set
4. Clear session cache: `php artisan session:flush`

```bash
# Check auth configuration
cat config/auth.php | grep -A 5 "providers"

# Should show:
'users' => [
    'driver' => 'tenant_aware',
    'model' => Webkul\User\Models\User::class,
],
```

#### Issue 4: Performance Degradation

**Symptoms**: Application slower after migration

**Solutions**:
1. Add indexes on `tenant_id` columns (should already exist)
2. Enable query caching
3. Optimize N+1 queries
4. Use eager loading

```bash
# Analyze slow queries
mysql -u [user] -p -e "SHOW FULL PROCESSLIST;"

# Add query logging
php artisan tinker

>>> DB::enableQueryLog();
>>> // Run some queries
>>> dd(DB::getQueryLog());
```

#### Issue 5: Migration Script Hangs

**Symptoms**: Migration script stops responding

**Solutions**:
1. Reduce batch size: `--batch-size=100`
2. Check MySQL timeout settings
3. Run in screen/tmux session
4. Check available disk space

```bash
# Run migration with smaller batches
php artisan tenant:migrate-existing --batch-size=100

# Or run in background
nohup php artisan tenant:migrate-existing > migration.log 2>&1 &
tail -f migration.log
```

### Getting Help

If you encounter issues not covered here:

1. **Check Logs**:
   ```bash
   tail -f storage/logs/laravel.log
   ```

2. **Enable Debug Mode**:
   ```bash
   # In .env
   APP_DEBUG=true
   APP_LEVEL=debug
   ```

3. **Check Database**:
   ```sql
   -- Verify tenant exists
   SELECT * FROM tenants;

   -- Check for orphaned records
   SELECT COUNT(*) FROM users WHERE tenant_id IS NULL;

   -- Check foreign key constraints
   SELECT
       TABLE_NAME,
       CONSTRAINT_NAME,
       REFERENCED_TABLE_NAME
   FROM information_schema.KEY_COLUMN_USAGE
   WHERE REFERENCED_TABLE_NAME = 'tenants';
   ```

4. **Verify Configuration**:
   ```bash
   php artisan config:show tenant
   php artisan route:list | grep tenant
   ```

---

## Next Steps

After successful migration:

1. **Monitor Performance**: Keep an eye on performance metrics
2. **Review Security**: Audit access logs for suspicious activity
3. **Train Users**: Educate users about multi-tenant features
4. **Scale**: Consider adding more tenants
5. **Optimize**: Fine-tune quotas and limits based on usage

### Additional Resources

- [Multi-Tenancy Documentation](./MULTI_TENANCY.md)
- [Configuration Examples](./CONFIGURATION_EXAMPLES.md)
- [Tenant Authorization Guide](./TENANT_AUTHORIZATION.md)
- [Billing Configuration](./BILLING_CONFIGURATION.md)
- [API Reference](./MULTI_TENANCY.md#api-reference)

---

## Appendix: Quick Reference

### Essential Commands

```bash
# Check tenant status
php artisan tenant:status

# Switch tenant context
php artisan tenant:switch --tenant-id=1

# List all tenants
php artisan tenant:list

# Create new tenant
php artisan tenant:create

# Recalculate usage
php artisan tenant:usage --recalculate

# Clear tenant cache
php artisan tenant:clear-cache
```

### Database Queries

```sql
-- Show all tenants
SELECT id, name, subdomain, domain, is_active FROM tenants;

-- Show tenant usage
SELECT
    t.name,
    u.users_count,
    u.contacts_count,
    u.leads_count,
    u.storage_used_mb
FROM tenants t
LEFT JOIN tenant_usage u ON u.tenant_id = t.id;

-- Find orphaned records (should return 0)
SELECT
    'users' as table_name,
    COUNT(*) as orphaned_count
FROM users WHERE tenant_id IS NULL
UNION ALL
SELECT
    'leads' as table_name,
    COUNT(*) as orphaned_count
FROM leads WHERE tenant_id IS NULL;

-- Show subscriptions expiring soon
SELECT
    t.name,
    s.ends_at,
    DATEDIFF(s.ends_at, NOW()) as days_until_expiry
FROM tenant_subscriptions s
JOIN tenants t ON t.id = s.tenant_id
WHERE s.status = 'active'
AND s.ends_at <= DATE_ADD(NOW(), INTERVAL 7 DAY)
ORDER BY s.ends_at ASC;
```

### Configuration Files

Key files to review:

- `config/tenant.php` - Tenant configuration
- `config/auth.php` - Authentication configuration
- `app/Http/Kernel.php` - Middleware registration
- `config/concord.php` - Module registration
- `.env` - Environment variables

---

**Migration Complete!** 🎉

Your Laravel CRM is now running in multi-tenant mode. You can create additional tenants, manage subscriptions, and enjoy the benefits of multi-tenancy.

For questions or issues, refer to the [Troubleshooting](#troubleshooting) section or consult the main [Multi-Tenancy Documentation](./MULTI_TENANCY.md).
