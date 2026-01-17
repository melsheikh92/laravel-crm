# Multi-Tenancy Support - Complete Guide

## Table of Contents

1. [Overview](#overview)
2. [Architecture](#architecture)
3. [Deployment Guide](#deployment-guide)
4. [Super Admin Guide](#super-admin-guide)
5. [Tenant Admin Guide](#tenant-admin-guide)
6. [API Reference](#api-reference)
7. [Security](#security)
8. [Troubleshooting](#troubleshooting)

---

## Overview

The Laravel CRM Multi-Tenancy system enables a single installation to serve multiple organizations (tenants) with complete data isolation, per-tenant branding, user management, resource quotas, billing integration, and automated provisioning.

### Key Features

- ✅ **Complete Data Isolation**: Every tenant's data is strictly separated at the database level
- ✅ **Per-Tenant Branding**: Custom logos, colors, company names, and domains
- ✅ **Tenant-Specific User Management**: Isolated user pools with invitation system
- ✅ **Resource Quotas**: Track and enforce limits on users, contacts, leads, and storage
- ✅ **Centralized Billing**: Stripe/PayPal integration with subscription management
- ✅ **Automated Provisioning**: Self-service tenant registration with instant setup
- ✅ **Super Admin Dashboard**: Manage all tenants from a central interface
- ✅ **Custom Domain Support**: Tenants can use their own domains with SSL verification

### System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Super Admin (tenant_id = null)           │
│  - Manages all tenants                                       │
│  - Accesses billing and provisioning                         │
│  - Can switch between tenants                                │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    Central Domain                            │
│  - Super admin dashboard at /admin/super-admin              │
│  - Tenant registration at /tenant/register                   │
│  - Installer and system routes                               │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   Tenant Identification Middleware           │
│  - Identifies tenant from domain/subdomain                   │
│  - Sets tenant context for request lifecycle                 │
│  - Handles tenant switching for super admin                  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌──────────────────────┬──────────────────────┬──────────────────┐
│    Tenant 1          │    Tenant 2          │    Tenant N      │
│  tenant1.example.com │  tenant2.example.com │  ...             │
│                      │                      │                  │
│  - Isolated Data     │  - Isolated Data     │  - Isolated Data │
│  - Custom Branding   │  - Custom Branding   │  - Custom Brand. │
│  - Own Users         │  - Own Users         │  - Own Users     │
│  - Resource Quotas   │  - Resource Quotas   │  - Resource Quot.│
│  - Billing           │  - Billing           │  - Billing       │
└──────────────────────┴──────────────────────┴──────────────────┘
```

---

## Architecture

### Database Schema

The multi-tenancy system uses a **single database, tenant_id column** approach:

#### Core Tenant Tables

- **`tenants`**: Main tenant records (id, name, domain, subdomain, settings)
- **`tenant_subscriptions`**: Links tenants to subscription plans
- **`tenant_usage`**: Tracks resource usage per tenant
- **`tenant_settings`**: Key-value configuration per tenant
- **`tenant_domains`**: Custom domain management
- **`tenant_invitations`**: User invitation tokens
- **`subscription_plans`**: Available subscription plans
- **`invoices`** & **`invoice_items`**: Billing records
- **`payment_methods`**: Stored payment methods

#### Tenant-Scoped Tables

All core business tables have `tenant_id` columns:
- users, roles, groups
- leads, sources, types, stages, pipelines
- persons, organizations
- activities, files, participants
- emails, attachments
- products, inventories
- quotes, items
- And 40+ more tables...

### Request Lifecycle

```
1. Incoming Request
   ↓
2. IdentifyTenant Middleware
   - Extracts domain/subdomain from request
   - Looks up tenant in database
   - Sets tenant context via TenantManager
   ↓
3. SwitchTenant Middleware (if super admin)
   - Checks for ?switch_tenant={id} parameter
   - Temporarily switches tenant context
   - Logs switch for audit trail
   ↓
4. Tenant-Aware Authentication
   - Validates user belongs to current tenant
   - Creates tenant-scoped session
   ↓
5. Tenant Scope Applied
   - All queries automatically filtered by tenant_id
   - Relationships respect tenant boundaries
   ↓
6. Response
   - Tenant branding applied to UI
   - Tenant-specific settings used
```

### Key Components

#### 1. TenantManager (Service)

Manages current tenant context throughout request lifecycle:

```php
// Get current tenant
$tenant = tenant(); // Returns Tenant instance or null

// Set tenant context
setTenant($tenant); // From instance
setTenant(1); // From ID

// Helper functions
$tenantId = tenantId(); // Get ID
if (hasTenant()) { // Check if set
    // Tenant context exists
}

// Temporary tenant switching (for background jobs)
asTenant($tenantId, function() {
    // Code runs with this tenant context
    // Original tenant restored automatically
});
```

#### 2. IdentifyTenant Middleware

Automatically identifies tenant from request:

```php
// Strategies (configurable via config/tenant.php)
- 'domain': Matches full domain (tenant1.example.com)
- 'subdomain': Matches subdomain only (tenant1)
- 'domain_or_subdomain': Tries both (default)

// Exempt Routes (work without tenant)
- installer* (installation process)
- admin/super-admin* (super admin panel)
- tenant/register (public registration)
```

#### 3. TenantScope (Eloquent Scope)

Automatically filters all model queries by tenant_id:

```php
// Models using BelongsToTenant trait
class Lead extends Model {
    use BelongsToTenant;
}

// All queries automatically scoped
Lead::all(); // Only current tenant's leads
Lead::where('status', 'active')->get(); // Scoped

// Bypass scope (super admin only)
Lead::withoutTenantScope()->get(); // All tenants
Lead::withTenant(2)->get(); // Specific tenant
```

#### 4. Tenant-Aware Authentication

Validates users belong to current tenant:

```php
// Login automatically validates:
// - User exists
// - User belongs to current tenant (or is super admin)
// - Credentials are correct

// Super admin identified by tenant_id = null
// Can access any tenant via SwitchTenant middleware
```

#### 5. TenantSettings Service

Cached, type-safe tenant configuration:

```php
// Get setting with fallback
$logo = tenant_setting('branding.logo');
$locale = tenant_setting('locale', 'en');

// Set setting
set_tenant_setting('company_name', 'Acme Corp', 'string');

// Bulk operations
tenant_settings()->setMultiple([
    'branding.logo' => $path,
    'locale' => 'en',
]);
```

---

## Deployment Guide

### Prerequisites

- Laravel CRM installed
- Database configured (MySQL 5.7+ / PostgreSQL 9.6+ / SQLite 3.8.8+)
- PHP 7.4+ or 8.0+
- Composer dependencies installed
- Web server (Apache/Nginx) with mod_rewrite or equivalent

### Installation Steps

#### 1. Run Migrations

```bash
# Run all tenant-related migrations
php artisan migrate

# Key migrations include:
# - Create tenants table
# - Add tenant_id to all core tables
# - Create tenant_settings, tenant_usage, tenant_domains
# - Create subscription_plans, tenant_subscriptions
# - Create invoices, invoice_items, payment_methods
```

#### 2. Configure Environment Variables

Add to `.env` file:

```env
# Tenant Identification
TENANT_IDENTIFICATION=domain_or_subdomain
TENANT_CENTRAL_DOMAIN=https://your-crm-domain.com

# Database Strategy
TENANT_DATABASE_STRATEGY=single

# Middleware
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Provisioning
TENANT_REGISTRATION_ENABLED=true
TENANT_VERIFICATION_REQUIRED=true
TENANT_DEFAULT_PLAN=free

# Caching
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=60

# Quotas
QUOTA_ENFORCEMENT_ENABLED=true
QUOTA_SOFT_MODE=false
```

#### 3. Configure DNS

**Option A: Subdomain-Based (Recommended)**

Add wildcard DNS record:

```
*.crm.example.com. 3600 IN A 192.0.2.1
```

This allows:
- tenant1.crm.example.com
- tenant2.crm.example.com
- Any subdomain works automatically

**Option B: Domain-Based**

Add individual A records for each tenant:

```
tenant1.example.com. 3600 IN A 192.0.2.1
tenant2.example.com. 3600 IN A 192.0.2.1
```

#### 4. Configure Web Server

**Apache Configuration**

```apache
<VirtualHost *:80>
    ServerName crm.example.com
    ServerAlias *.crm.example.com

    DocumentRoot /var/www/crm/public

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# SSL with Let's Encrypt (certbot)
<VirtualHost *:443>
    ServerName crm.example.com
    ServerAlias *.crm.example.com

    DocumentRoot /var/www/crm/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/crm.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/crm.example.com/privkey.pem

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**Nginx Configuration**

```nginx
server {
    listen 80;
    server_name crm.example.com *.crm.example.com;

    root /var/www/crm/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}

# SSL with Let's Encrypt
server {
    listen 443 ssl http2;
    server_name crm.example.com *.crm.example.com;

    root /var/www/crm/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/crm.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/crm.example.com/privkey.pem;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

#### 5. Configure Storage

```bash
# Create symbolic link for public storage
php artisan storage:link

# Set proper permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

#### 6. Create Super Admin User

```bash
# Using tinker
php artisan tinker

>>> use Webkul\User\Models\User;
>>> use Webkul\User\Models\Role;
>>>
>>> // Create super admin (tenant_id = null)
>>> $user = User::create([
...     'name' => 'Super Admin',
...     'email' => 'admin@example.com',
...     'password' => bcrypt('your-password'),
...     'tenant_id' => null, // NULL = super admin
...     'role_id' => 1, // Administrator role
... ]);
>>>
>>> $user
```

#### 7. Create Subscription Plans

```bash
php artisan tinker

>>> use Webkul\Tenant\Models\SubscriptionPlan;
>>>
>>> // Free plan
>>> SubscriptionPlan::create([
...     'name' => 'Free',
...     'code' => 'free',
...     'description' => 'Perfect for small teams',
...     'price' => 0,
...     'currency' => 'USD',
...     'billing_interval' => 'monthly',
...     'trial_days' => 14,
...     'max_users' => 3,
...     'max_contacts' => 100,
...     'max_leads' => 50,
...     'max_storage_mb' => 1024,
...     'features' => ['Basic CRM', 'Email Integration', '3 Users'],
...     'is_active' => true,
... ]);
>>>
>>> // Pro plan
>>> SubscriptionPlan::create([
...     'name' => 'Pro',
...     'code' => 'pro',
...     'description' => 'For growing businesses',
...     'price' => 49.00,
...     'currency' => 'USD',
...     'billing_interval' => 'monthly',
...     'trial_days' => 14,
...     'max_users' => 10,
...     'max_contacts' => 5000,
...     'max_leads' => 2000,
...     'max_storage_mb' => 10240,
...     'features' => ['Advanced CRM', 'API Access', '10 Users'],
...     'is_active' => true,
... ]);
```

#### 8. Configure Caching (Recommended)

```bash
# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Clear if needed
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

#### 9. Configure Scheduler (For Billing)

Add to crontab:

```bash
* * * * * cd /var/www/crm && php artisan schedule:run >> /dev/null 2>&1
```

This runs scheduled tasks for:
- Trial period expiration
- Subscription renewals
- Payment retry attempts
- Usage tracking recalculation

### Custom Domain Setup

For tenants who want custom domains (e.g., `crm.tenant-company.com`):

#### DNS Configuration

Tenant should add CNAME record:

```
crm.tenant-company.com. 3600 IN CNAME tenant1.your-crm.com.
```

#### SSL Certificate

**Option A: Let's Encrypt (Free)**

```bash
# On your server
sudo certbot certonly --manual --preferred-challenges dns \
  -d crm.tenant-company.com
```

Add TXT record to verify ownership:

```
_acme-challenge.crm.tenant-company.com. 300 IN TXT "verification_token"
```

**Option B: Commercial Certificate**

Tenant purchases SSL certificate and provides:
- Certificate file
- Private key
- CA bundle

Enter these in tenant dashboard at `/admin/tenant/domains`.

### Verification

Test the deployment:

```bash
# 1. Check super admin access
curl -I https://your-crm.com/admin/super-admin
# Should return 200 if logged in, 302 redirect if not

# 2. Check tenant registration
curl -I https://your-crm.com/tenant/register
# Should return 200

# 3. Test tenant identification
curl -I https://tenant1.your-crm.com/admin/dashboard
# Should identify tenant and redirect appropriately

# 4. Check migrations
php artisan migrate:status
# All tenant migrations should show as "Done"

# 5. Test tenant context
php artisan tinker
>>> tenant(); // Should return null (no context in CLI)
>>> tenantId(); // Should return null
```

### Production Checklist

- [ ] Wildcard DNS configured
- [ ] SSL certificates installed
- [ ] Storage link created
- [ ] File permissions correct
- [ ] Super admin user created
- [ ] Subscription plans created
- [ ] Environment variables configured
- [ ] Scheduler configured
- [ ] Cache optimized
- [ ] Queue worker running (if using queues)
- [ ] Backups configured
- [ ] Monitoring configured
- [ ] Rate limiting configured
- [ ] Security headers configured

---

## Super Admin Guide

Super admins are users with `tenant_id = null`. They have special privileges to manage all tenants.

### Accessing Super Admin Panel

Navigate to: `https://your-crm.com/admin/super-admin`

### Dashboard Overview

The super admin dashboard shows:
- Total tenants count
- Active vs inactive tenants
- Recent tenant registrations
- System-wide statistics
- Quick action buttons

### Managing Tenants

#### View All Tenants

Navigate to: `/admin/super-admin/tenants`

- Search tenants by name, domain, or subdomain
- Filter by status (active/inactive/all)
- Sort by creation date or name
- View tenant statistics

#### Create Tenant Manually

1. Click "Create Tenant" button
2. Fill in tenant details:
   - **Name**: Company name
   - **Domain**: Custom domain (optional)
   - **Subdomain**: Subdomain for URL
   - **Email**: Admin user email
   - **Password**: Admin user password
   - **Plan**: Select subscription plan
3. Click "Create"

System automatically:
- Creates tenant record
- Creates admin user
- Sets up subscription
- Initializes usage tracking
- Applies default settings
- Sends welcome email

#### View Tenant Details

Click on any tenant to see:
- **Overview**: Basic information, status, creation date
- **Usage Statistics**:
  - Users count vs limit
  - Contacts count vs limit
  - Leads count vs limit
  - Storage usage vs limit
- **Subscription**: Current plan, billing interval, status
- **Domains**: Custom domains and verification status
- **Recent Activity**: Recent actions within this tenant

#### Edit Tenant

1. Open tenant detail view
2. Click "Edit" button
3. Update fields:
   - Name
   - Domain
   - Subdomain
   - Status (active/inactive)
4. Click "Update"

#### Change Tenant Subscription

1. Open tenant detail view
2. Click "Subscription" button
3. Modify:
   - Plan
   - Status (active, cancelled, trial, expired)
   - Trial end date (if applicable)
4. Click "Update"

#### Suspend Tenant

1. Open tenant detail view
2. Click "Suspend" button
3. Confirm action

What happens:
- Tenant status changes to inactive
- All user sessions invalidated
- Login blocked for tenant users
- Data preserved (soft delete)
- Suspension email sent to admin

#### Reactivate Tenant

1. Open tenant detail view
2. Click "Reactivate" button
3. Confirm action

What happens:
- Tenant status changes to active
- Login restored for tenant users
- Reactivation email sent to admin

#### Delete Tenant

⚠️ **WARNING**: This is permanent!

1. Open tenant detail view
2. Click "Delete" button
3. Confirm deletion

What happens:
- Tenant marked as deleted (soft delete)
- Data retained for configured retention period
- After retention period, data permanently removed
- Cannot be undone

### Switching Between Tenants

Super admins can view any tenant's data:

#### Method 1: Via URL Parameter

```
https://your-crm.com/admin/leads?switch_tenant=5
```

This switches context to tenant ID 5 and shows their leads.

#### Method 2: Via Dashboard

1. Go to tenant detail view
2. Click "Switch to Tenant" button

You'll be logged into that tenant's admin panel with full access.

#### Return to Super Admin

When switched to a tenant:
- Click "Back to Super Admin" in navigation
- Or visit `/admin/super-admin`

### Managing Subscription Plans

Create and manage subscription plans via database:

```php
// View all plans
SubscriptionPlan::all();

// Create new plan
SubscriptionPlan::create([
    'name' => 'Enterprise',
    'code' => 'enterprise',
    'description' => 'For large organizations',
    'price' => 199.00,
    'currency' => 'USD',
    'billing_interval' => 'monthly',
    'trial_days' => 30,
    'max_users' => null, // unlimited
    'max_contacts' => null,
    'max_leads' => null,
    'max_storage_mb' => 102400, // 100GB
    'features' => [
        'Unlimited Users',
        'Unlimited Contacts',
        'Priority Support',
        'Custom Integrations',
    ],
    'is_active' => true,
]);

// Update plan
$plan->update(['price' => 249.00]);

// Deactivate plan
$plan->update(['is_active' => false]);
```

### Monitoring and Analytics

#### Tenant Registration Trends

Monitor growth via:
```php
// Registrations in last 30 days
$recentTenants = Tenant::where('created_at', '>=', now()->subDays(30))
    ->count();
```

#### Usage Statistics

View system-wide usage:
```php
// Total users across all tenants
$totalUsers = User::count();

// Total contacts
$totalContacts = Person::count();

// Total leads
$totalLeads = Lead::count();
```

#### Revenue Tracking

Track subscription revenue:
```php
// Active subscriptions
$activeSubscriptions = TenantSubscription::active()
    ->with('plan')
    ->get();

// Monthly recurring revenue (MRR)
$MRR = $activeSubscriptions->sum(function($sub) {
    return $sub->plan->price;
});
```

### Audit Logging

All super admin actions are logged:
- Tenant creation/deletion
- Subscription changes
- Tenant switches
- Login attempts

View logs in `storage/logs/laravel.log` or configure a log viewer package.

### Best Practices

1. **Tenant Verification**
   - Verify tenant identity before making changes
   - Double-check tenant ID before deletion

2. **Backup Before Bulk Operations**
   ```bash
   php artisan backup:run --only-db
   ```

3. **Monitor Resource Usage**
   - Check tenant usage dashboard regularly
   - Identify tenants nearing limits
   - Proactively reach out about upgrades

4. **Security**
   - Use strong passwords
   - Enable 2FA when available
   - Limit super admin accounts
   - Review audit logs regularly

5. **Communication**
   - Notify tenants of planned changes
   - Send reminders before suspending
   - Provide clear reason for actions

---

## Tenant Admin Guide

Tenant admins are regular users (with `tenant_id` set) who manage their organization's CRM.

### Initial Setup

#### Registration Flow (Self-Service)

If enabled, new tenants can register:

1. Visit: `https://your-crm.com/tenant/register`
2. Fill in 5-step form:
   - **Step 1**: Company Details
     - Company name
     - Industry
     - Company size
   - **Step 2**: Subdomain
     - Choose subdomain (e.g., `acme-corp`)
     - System checks availability in real-time
   - **Step 3**: Plan Selection
     - Choose from available plans
     - View features and pricing
   - **Step 4**: Admin Account
     - Your name
     - Email address
     - Password
   - **Step 5**: Review
     - Review all information
     - Submit registration
3. System automatically provisions tenant
4. Welcome email sent with login URL

#### First Login

After registration or invitation:

1. Check email for login credentials
2. Visit tenant URL: `https://acme-corp.your-crm.com/admin/login`
3. Enter email and password
4. Two-factor authentication (if enabled)
5. Dashboard loads

### Dashboard Overview

The tenant dashboard shows:
- **Welcome Message**: With company name
- **Quick Stats**: Users, contacts, leads count
- **Usage Progress Bars**:
  - Users: 8/10 (80%)
  - Contacts: 450/5000 (9%)
  - Leads: 120/2000 (6%)
  - Storage: 2.1 GB / 10 GB (21%)
- **Recent Activity**: Recent actions
- **Quick Actions**: Create lead, add user, etc.

### Managing Users

#### Invite New User

1. Navigate to Settings → Users
2. Click "Invite User" button
3. Fill in:
   - **Name**: User's full name
   - **Email**: User's email address
   - **Role**: Select role (Administrator, Manager, Sales, etc.)
4. Click "Send Invitation"

Email sent with:
- Invitation link
- Token (expires in configured days, default 7)
- Registration form (pre-filled with email)
- Expiration date

User clicks link, sets password, account created.

#### Add User Directly

1. Navigate to Settings → Users
2. Click "Add User" button
3. Fill in:
   - **Name**
   - **Email**
   - **Password**
   - **Role**
4. Click "Create"

#### Edit User

1. Go to Settings → Users
2. Click on user
3. Click "Edit"
4. Update:
   - Name
   - Email
   - Role
   - Password (optional)
5. Click "Update"

#### Delete User

1. Go to Settings → Users
2. Click on user
3. Click "Delete"
4. Confirm

User account deleted (soft delete). Data remains but user cannot login.

#### Manage Roles

1. Navigate to Settings → Roles
2. View existing roles
3. Create custom roles:
   - Name
   - Permissions (check boxes)
   - Description

### Managing Branding

Customize your CRM appearance:

1. Navigate to Settings → Branding
2. Upload files:
   - **Logo** (max 2MB, JPG/PNG/WebP/SVG)
   - **Favicon** (max 1MB, ICO/PNG/JPG)
3. Set colors:
   - **Primary Color**: Main theme color (hex, e.g., #4F46E5)
   - **Secondary Color**: Accent color (hex, e.g., #10B981)
4. Enter text:
   - **Company Name**: Your organization name
   - **Tagline**: Short description
5. Click "Save"

Preview updates in real-time.

### Managing Custom Domains

Use your own domain instead of subdomain:

#### Add Custom Domain

1. Navigate to Settings → Domains
2. Click "Add Domain" button
3. Enter domain: `crm.yourcompany.com`
4. Click "Add"

#### Verify Domain Ownership

1. Open domain detail view
2. Follow verification instructions:

**Method A: DNS TXT Record (Recommended)**

Add TXT record to your domain's DNS:

```
txt-verification.crm.yourcompany.com. 300 IN TXT "verification_token_from_system"
```

**Method B: HTML File Upload**

Upload verification file to your web server:

```
https://crm.yourcompany.com/.well-known/tenant-verification.txt
```

File content: `verification_token_from_system`

3. Click "Verify" button
4. System checks DNS or file
5. Once verified, domain becomes active

#### Configure SSL

After domain verification:

1. Obtain SSL certificate:
   - **Option A**: Let's Encrypt (free)
   - **Option B**: Commercial certificate
2. Upload certificate files:
   - Certificate file
   - Private key
   - CA bundle (optional)
3. Click "Save SSL"

See [CUSTOM_DOMAIN_SSL_REQUIREMENTS.md](CUSTOM_DOMAIN_SSL_REQUIREMENTS.md) for detailed SSL setup instructions.

#### Set Primary Domain

If you have multiple custom domains:

1. Click "Make Primary" on desired domain
2. Confirm action

This domain becomes the main URL for your tenant.

### Managing Subscription

View current subscription details:

1. Navigate to Settings → Billing → Subscription
2. View:
   - **Current Plan**: Plan name and features
   - **Billing Interval**: Monthly/quarterly/yearly
   - **Price**: Per billing interval
   - **Status**: Active/Trial/Cancelled/Expired
   - **Next Billing Date**: When next payment due
   - **Trial End Date**: If on trial
   - **Usage**: Current vs limits

#### Upgrade Plan

1. Click "Change Plan" button
2. Select new plan
3. Click "Upgrade"
4. Payment processed via gateway
5. Plan updated immediately

#### Downgrade Plan

1. Click "Change Plan" button
2. Select lower-tier plan
3. Click "Downgrade"
4. Change effective at next billing period
5. Current limits remain until then

#### Cancel Subscription

1. Click "Cancel Subscription" button
2. Choose cancellation option:
   - **Immediate**: Access ends immediately
   - **End of Period**: Access continues until period ends
3. Enter reason (optional)
4. Confirm cancellation

Access continues until end of billing period (if chosen).

#### Resume Subscription

If subscription was cancelled but not yet expired:

1. Click "Resume Subscription" button
2. Confirm action
3. Subscription reactivated

### Viewing Invoices

Access payment history:

1. Navigate to Settings → Billing → Invoices
2. View list of all invoices
3. Click invoice to view:
   - Invoice number
   - Billing period
   - Line items
   - Subtotal, tax, total
   - Payment status
   - Due date
   - Download PDF button

### Managing Payment Methods

Add and manage payment methods:

1. Navigate to Settings → Billing → Payment Methods
2. Click "Add Payment Method"
3. Enter card details (processed via Stripe/PayPal)
4. Click "Save"

Methods shown:
- Card type (Visa, Mastercard, etc.)
- Last 4 digits
- Expiry date
- Default badge

Set default by clicking "Make Default" on a method.

### Monitoring Usage

View resource consumption:

1. Navigate to Settings → Usage
2. View dashboard with:

**Users**
- Current: 8
- Limit: 10
- Percentage: 80%
- Progress bar: Yellow (warning)

**Contacts**
- Current: 450
- Limit: 5000
- Percentage: 9%
- Progress bar: Green (healthy)

**Leads**
- Current: 120
- Limit: 2000
- Percentage: 6%
- Progress bar: Green (healthy)

**Storage**
- Current: 2.1 GB
- Limit: 10 GB
- Percentage: 21%
- Progress bar: Green (healthy)

3. If any resource at 90%+, progress bar turns red
4. "Upgrade Plan" button shown if limits exceeded

### Settings Management

#### General Settings

1. Navigate to Settings → General
2. Configure:
   - **Company Name**: Your organization name
   - **Timezone**: Your timezone
   - **Locale**: Language preference
   - **Currency**: Currency for quotes and invoices
   - **Date Format**: Display format
   - **Time Format**: 12h or 24h
3. Click "Save"

#### Feature Flags

Enable/disable features:

1. Navigate to Settings → Features
2. Toggle features:
   - Email Integration
   - Calendar Sync
   - API Access
   - Webhooks
   - Two-Factor Authentication
3. Click "Save"

#### Email Configuration

Configure outgoing email:

1. Navigate to Settings → Email
2. Configure SMTP:
   - SMTP Host
   - SMTP Port
   - Encryption (TLS/SSL)
   - SMTP Username
   - SMTP Password
   - From Email
   - From Name
3. Click "Test Email" to verify
4. Click "Save"

### Data Management

#### Import Data

1. Navigate to Settings → Data Import
2. Select entity type:
   - Leads
   - Contacts
   - Organizations
   - Products
3. Download CSV template
4. Fill in data
5. Upload CSV file
6. Map columns
7. Click "Import"

#### Export Data

1. Navigate to any entity list (Leads, Contacts, etc.)
2. Click "Export" button
3. Select format:
   - CSV
   - Excel
   - PDF
4. Click "Download"

#### Backup Data

Automatic backups configured by super admin. To create manual backup:

```bash
# Via CLI (super admin only)
php artisan backup:run --only-db --tenant-id=5
```

### Security Best Practices

1. **Strong Passwords**
   - Use minimum 12 characters
   - Mix letters, numbers, symbols
   - Never reuse passwords

2. **Two-Factor Authentication**
   - Enable for all admin users
   - Use authenticator app (not SMS)

3. **User Roles**
   - Grant minimum required permissions
   - Review regularly
   - Remove access for departed employees

4. **Data Privacy**
   - Only collect necessary data
   - Comply with GDPR/CCPA
   - Implement data retention policies

5. **Regular Audits**
   - Review user access logs
   - Check for unusual activity
   - Verify data integrity

### Getting Help

- **Documentation**: Available in-app and online
- **Support**: Submit ticket via Settings → Support
- **Email**: support@your-crm.com
- **Status Page**: status.your-crm.com

---

## API Reference

### Helper Functions

```php
// Tenant Context
tenant(): ?Tenant // Get current tenant instance
tenantId(): ?int // Get current tenant ID
hasTenant(): bool // Check if tenant context exists
setTenant($tenant): void // Set tenant context
forgetTenant(): void // Clear tenant context

// Temporary Tenant Switching
asTenant($tenantId, callable $callback): mixed // Run callback with tenant context

// Tenant Settings
tenant_setting(string $key, $default = null): mixed // Get setting
set_tenant_setting(string $key, $value, string $type = 'string'): bool // Set setting
has_tenant_setting(string $key): bool // Check if setting exists
forget_tenant_setting(string $key): bool // Delete setting
tenant_settings(): TenantSettings // Get settings service instance

// Usage Tracking
usage_tracker(): UsageTracker // Get usage tracker service
track_usage(string $resource, int $count = 1): bool // Track usage
increment_usage(string $resource): bool // Increment usage
decrement_usage(string $resource): bool // Decrement usage
has_exceeded_quota(): bool // Check if any quota exceeded
get_usage_percentage(string $resource): float // Get usage percentage

// Quota Checks
check_quota(string $resource): void // Check quota (throws if exceeded)
get_quota_limit(string $resource): ?int // Get resource limit
get_quota_usage(string $resource): int // Get current usage
can_create_resource(string $resource): bool // Check if can create

// Branding
tenant_branding(): array // Get all branding settings
tenant_logo(): string // Get logo URL
tenant_favicon(): string // Get favicon URL
tenant_company_name(): string // Get company name
tenant_tagline(): string // Get tagline
tenant_primary_color(): string // Get primary color
tenant_secondary_color(): string // Get secondary color
```

### Model Methods

#### Tenant Model

```php
// Scopes
Tenant::active()->get(); // Active tenants only
Tenant::inactive()->get(); // Inactive tenants only

// Finding
Tenant::findByDomain('tenant1.example.com'); // Find by domain
Tenant::findBySubdomain('tenant1'); // Find by subdomain
Tenant::matchDomain('tenant1.example.com'); // Match domain or subdomain

// Methods
$tenant->isActive(); // Check if active
$tenant->activate(); // Mark as active
$tenant->deactivate(); // Mark as inactive
$tenant->getUrl(); // Get tenant URL
$tenant->getSetting('key', 'default'); // Get setting
$tenant->setSetting('key', 'value'); // Set setting
$tenant->hasSetting('key'); // Check if has setting
$tenant->removeSetting('key'); // Remove setting

// Relationships
$tenant->subscription; // Get subscription
$tenant->usage; // Get usage stats
$tenant->invoices; // Get invoices
$tenant->domains; // Get custom domains
$tenant->settings; // Get all settings
```

#### TenantSubscription Model

```php
// Scopes
TenantSubscription::active()->get(); // Active subscriptions
TenantSubscription::cancelled()->get(); // Cancelled subscriptions
TenantSubscription::onTrial()->get(); // On trial
TenantSubscription::expired()->get(); // Expired subscriptions

// Methods
$subscription->isActive(); // Check if active
$subscription->isCancelled(); // Check if cancelled
$subscription->isOnTrial(); // Check if on trial
$subscription->isExpired(); // Check if expired
$subscription->isInGracePeriod(); // Check if in grace period
$subscription->cancel($atPeriodEnd = true); // Cancel subscription
$subscription->markAsExpired(); // Mark as expired
$subscription->getRemainingDays(); // Days remaining in period
$subscription->getRemainingTrialDays(); // Trial days remaining

// Relationships
$subscription->tenant; // Get tenant
$subscription->plan; // Get plan
$subscription->invoices; // Get invoices
$subscription->paymentMethod; // Get payment method
```

#### SubscriptionPlan Model

```php
// Scopes
SubscriptionPlan::active()->get(); // Active plans
SubscriptionPlan::monthly()->get(); // Monthly billing
SubscriptionPlan::yearly()->get(); // Yearly billing

// Methods
$plan->getLimit('users'); // Get resource limit
$plan->hasFeature('API Access'); // Check if has feature
$plan->getDisplayPrice(); // Get formatted price
$plan->getBillingLabel(); // Get billing interval label

// Relationships
$plan->subscriptions; // Get subscriptions
```

#### TenantUsage Model

```php
// Methods
$usage->incrementResource('users', 1); // Increment count
$usage->decrementResource('users', 1); // Decrement count
$usage->getResourceCount('users'); // Get count
$usage->getUsagePercentages(); // Get all percentages
$usage->hasExceededLimits(); // Check if any limit exceeded
$usage->getExceededResource(); // Get first exceeded resource
$usage->recalculate(); // Recalculate from DB

// Relationships
$usage->tenant; // Get tenant
```

### Model Scopes (BelongsToTenant Trait)

```php
// Applied to all tenant-scoped models
Lead::all(); // Only current tenant's leads
Lead::where('status', 'active')->get(); // Filtered by tenant

// Bypass scope (super admin only)
Lead::withoutTenantScope()->get(); // All tenants
Lead::allTenants()->get(); // Alias for withoutTenantScope
Lead::withTenant(5)->get(); // Specific tenant only

// Model methods
$lead->tenant; // Get tenant relationship
$lead->isTenantScoped(); // Check if has tenant_id
$lead->belongsToCurrentTenant(); // Check if belongs to current tenant
```

### Services

#### TenantManager

```php
$manager = app('tenant.manager');

// Core methods
$manager->getTenant(); // Get current tenant
$manager->setTenant($tenant); // Set tenant
$manager->getTenantId(); // Get tenant ID
$manager->hasTenant(); // Check if has tenant
$manager->forgetTenant(); // Clear tenant

// Advanced
$manager->asTenant($id, $callback); // Temporarily switch tenant
$manager->getOriginalTenant(); // Get original before switch
$manager->restoreOriginalTenant(); // Restore original

// Session
$manager->initializeFromSession(); // Restore from session

// Convenience
$manager->isActive(); // Check if tenant active
$manager->getSetting($key, $default); // Get setting
$manager->setSetting($key, $value); // Set setting
$manager->getUrl(); // Get tenant URL
```

#### TenantSettings

```php
$settings = app('tenant.settings');

// Basic operations
$settings->get('key', 'default'); // Get setting
$settings->set('key', 'value'); // Set setting
$settings->has('key'); // Check if exists
$settings->forget('key'); // Delete setting
$settings->all(); // Get all settings

// Bulk operations
$settings->setMultiple(['key1' => 'val1', 'key2' => 'val2']);
$settings->getMultiple(['key1', 'key2']);

// Cache management
$settings->clearCache(); // Clear all cache
$settings->clearCache('key'); // Clear specific key

// Multi-tenant
$settings->setTenant($tenantId); // Change tenant
$settings->getTenant(); // Get current tenant
TenantSettings::forTenant($id); // Create for specific tenant
```

#### UsageTracker

```php
$tracker = app('usage.tracker');

// Track usage
$tracker->track('users', 1); // Track increment
$tracker->increment('users'); // Alias for track
$tracker->decrement('users'); // Track decrement

// Get usage
$tracker->getUsage('users'); // Get count
$tracker->getStatistics(); // Get all stats
$tracker->getUsagePercentage('users'); // Get percentage

// Check limits
$tracker->hasExceededLimits(); // Check if any exceeded
$tracker->getExceededResource(); // Get first exceeded

// Recalculate
$tracker->recalculate(); // From database
$tracker->syncAll(); // Sync all tenants
$tracker->trackStorage($path, $size); // Track file upload
```

#### TenantProvisioner

```php
$provisioner = app('tenant.provisioner');

// Provision new tenant
$tenant = $provisioner->provision([
    'name' => 'Acme Corp',
    'subdomain' => 'acme-corp',
    'domain' => null,
    'email' => 'admin@acme.com',
    'password' => bcrypt('secret'),
    'plan_id' => 1,
]);

// Lifecycle
$provisioner->deprovision($tenant); // Soft delete
$provisioner->suspend($tenant, 'reason'); // Suspend
$provisioner->reactivate($tenant); // Reactivate

// Individual steps
$provisioner->createTenant($data); // Create tenant record
$provisioner->createAdminUser($tenant, $data); // Create admin
$provisioner->createSubscription($tenant, $planId); // Create subscription
$provisioner->initializeUsageTracking($tenant); // Init usage
$provisioner->createDefaultRoles($tenant); // Create roles
$provisioner->applyDefaultSettings($tenant); // Apply settings
$provisioner->sendWelcomeEmail($tenant, $user); // Send email
```

### Middleware

#### IdentifyTenant

```php
// Automatically applied to web/api middleware groups

// Configuration in config/tenant.php
'identification' => 'domain_or_subdomain', // Strategy
'central_domain' => 'https://central.example.com', // Central domain
'exempt_routes' => ['installer*', 'admin/super-admin*'], // Exempt routes

// Behavior:
// 1. Extracts domain/subdomain from request
// 2. Looks up tenant in database
// 3. Sets tenant context via TenantManager
// 4. Allows exempt routes to work without tenant
// 5. Redirects to central domain if tenant not found on tenant URL
```

#### SwitchTenant

```php
// Automatically applied to web/api middleware groups

// Only affects super admins (tenant_id = null)
// Usage: ?switch_tenant={id}
// ?switch_tenant=0 clears tenant context

// Configuration in config/tenant.php
'middleware' => [
    'enable_switching' => true,
    'switch_parameter' => 'switch_tenant',
],
```

#### CheckQuotas

```php
// Must be manually applied to routes that create resources

Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('tenant.quota');

// Configuration in config/tenant.php
'quota_enforcement' => [
    'enabled' => true,
    'exempt_routes' => [],
    'soft_mode' => false,
    'grace_period_days' => 7,
],

// Throws QuotaExceeded exception if limit reached
```

### Controllers

#### SuperAdminController

```php
// Routes: /admin/super-admin

// Dashboard
GET /admin/super-admin - Dashboard overview

// Tenants
GET /admin/super-admin/tenants - List all tenants
GET /admin/super-admin/tenants/{id} - View tenant details
GET /admin/super-admin/tenants/create - Create tenant form
POST /admin/super-admin/tenants - Store new tenant
GET /admin/super-admin/tenants/{id}/edit - Edit tenant form
PUT /admin/super-admin/tenants/{id} - Update tenant
DELETE /admin/super-admin/tenants/{id} - Delete tenant
POST /admin/super-admin/tenants/{id}/activate - Activate tenant
POST /admin/super-admin/tenants/{id}/deactivate - Deactivate tenant
GET /admin/super-admin/tenants/{id}/subscription - Edit subscription
PUT /admin/super-admin/tenants/{id}/subscription - Update subscription
POST /admin/super-admin/tenants/{id}/switch - Switch to tenant
```

#### TenantRegistrationController

```php
// Routes: /tenant/register

GET /tenant/register - Registration form
POST /tenant/register/check-subdomain - Check subdomain availability
POST /tenant/register/validate-step - Validate registration step
POST /tenant/register - Complete registration
GET /tenant/register/plans - Get available plans (JSON)
```

#### TenantBrandingController

```php
// Routes: /admin/tenant/branding

GET /admin/tenant/branding/edit - Edit branding form
POST /admin/tenant/branding/update - Update branding
GET /admin/tenant/branding/get - Get branding data (JSON)
```

#### TenantDomainController

```php
// Routes: /admin/tenant/domains

GET /admin/tenant/domains - List domains
POST /admin/tenant/domains - Add domain
GET /admin/tenant/domains/{id} - View domain details
PUT /admin/tenant/domains/{id} - Update domain
DELETE /admin/tenant/domains/{id} - Delete domain
POST /admin/tenant/domains/{id}/verify - Verify domain ownership
POST /admin/tenant/domains/{id}/check-ssl - Check SSL certificate
POST /admin/tenant/domains/{id}/make-primary - Make primary domain
```

#### TenantUsageController

```php
// Routes: /admin/tenant/usage

GET /admin/tenant/usage - Usage dashboard
GET /admin/tenant/usage/data - Get usage data (JSON)
POST /admin/tenant/usage/recalculate - Recalculate usage
```

### Events

```php
// Tenant Provisioning
TenantCreating::class
TenantCreated::class
TenantProvisioning::class
TenantProvisioned::class

// Tenant Lifecycle
TenantSuspending::class
TenantSuspended::class
TenantReactivating::class
TenantReactivated::class
TenantDeprovisioning::class
TenantDeprovisioned::class

// Subscription
SubscriptionCreating::class
SubscriptionCreated::class
SubscriptionUpdating::class
SubscriptionUpdated::class
SubscriptionCancelling::class
SubscriptionCancelled::class
SubscriptionExpiring::class
SubscriptionExpired::class

// Usage
UsageExceeded::class
// Fires when a quota limit is exceeded

// Listen to events
Event::listen(TenantCreated::class, function ($event) {
    Log::info("Tenant created: {$event->tenant->name}");
});
```

---

## Security

### Data Isolation

The multi-tenancy system implements defense-in-depth for data isolation:

#### 1. Database Layer

- All tenant-scoped tables have `tenant_id` columns
- Foreign key constraints enforce referential integrity
- Indexes on `tenant_id` for query performance

#### 2. Query Layer

- `TenantScope` automatically filters all queries
- Applied via `BelongsToTenant` trait
- Super admins can bypass with `withoutTenantScope()`

#### 3. Authentication Layer

- `TenantAwareUserProvider` validates tenant on login
- Users can only login to their tenant
- Super admins identified by `tenant_id = null`

#### 4. Authorization Layer

- `Bouncer` validates tenant context on permission checks
- `verifyTenantOwnership()` for explicit ownership verification
- `canAccessTenant()` for tenant access control

#### 5. Application Layer

- Controllers can verify ownership
- Middleware enforces quotas
- Audit logging for sensitive operations

### Cross-Tenant Attack Prevention

#### Preventing Direct Access

```php
// BAD: User can pass any tenant_id
public function update($request, $id) {
    $lead = Lead::find($id); // No tenant check!
    $lead->update($request->all());
}

// GOOD: Tenant scope automatically applied
public function update($request, $id) {
    $lead = Lead::findOrFail($id); // Scoped to current tenant
    $lead->update($request->all());
}

// BEST: Explicit ownership verification
public function update($request, $id) {
    $lead = Lead::findOrFail($id);

    if (! bouncer()->verifyTenantOwnership($lead)) {
        abort(403, 'Unauthorized');
    }

    $lead->update($request->all());
}
```

#### Preventing Mass Assignment

```php
// BAD: User can set tenant_id via mass assignment
$lead = Lead::create($request->all());

// GOOD: tenant_id not in fillable, set automatically
// In Lead model:
protected $fillable = ['title', 'description', 'status'];
// tenant_id set by BelongsToTenant trait

// BEST: Explicit validation
$request->validate([
    'title' => 'required|string',
    'description' => 'nullable|string',
    'status' => 'required|string',
    // tenant_id NOT in validation rules
]);
```

#### Preventing IDOR (Insecure Direct Object Reference)

```php
// BAD: Sequential IDs allow enumeration
GET /leads/1
GET /leads/2
GET /leads/3

// GOOD: Tenant scope prevents cross-tenant access
// Even with sequential IDs, users can only access their tenant's records

// BEST: Use UUIDs (optional)
public function initialize() {
    $this->uuid = Str::uuid()->toString();
}
```

### Input Validation

#### Domain/Subdomain Validation

```php
// Subdomain validation rules
'subdomain' => [
    'required',
    'string',
    'min:3',
    'max:63',
    'regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/',
    'unique:tenants,subdomain',
    'not_in:' . implode(',', $reservedSubdomains),
],

// Reserved subdomains list
$reservedSubdomains = [
    'www', 'mail', 'ftp', 'admin', 'api', 'app', 'blog',
    'dev', 'staging', 'test', 'localhost', 'example',
    'ssl', 'cdn', 'media', 'static', 'assets', 'support',
    // ... etc
];
```

#### File Upload Validation

```php
// Logo upload validation
'logo' => [
    'nullable',
    'file',
    'max:2048', // 2MB
    'mimes:jpg,jpeg,png,webp,svg',
],

// Favicon upload validation
'favicon' => [
    'nullable',
    'file',
    'max:1024', // 1MB
    'mimes:ico,png,jpg,jpeg,webp',
],
```

### SQL Injection Prevention

```php
// Use parameter binding (Eloquent does this automatically)
$tenant = Tenant::where('domain', $domain)->first(); // Safe

// If using raw queries, use bindings
$tenant = DB::select(
    'SELECT * FROM tenants WHERE domain = ?',
    [$domain] // Parameter binding
);

// NEVER do this:
$tenant = DB::select("SELECT * FROM tenants WHERE domain = '$domain'"); // VULNERABLE!
```

### XSS Prevention

```php
// Blade auto-escapes output by default
{{ $tenant->name }} // Escaped

// For trusted content only
{!! $tenant->description !!} // Not escaped

// Sanitize user input
use Illuminate\Support\Str;

$cleanName = Str::sanitize($request->input('name'));
```

### CSRF Protection

```php
// All POST/PUT/DELETE routes protected by CSRF token
// Exempt webhook routes (payment gateways can't send CSRF tokens)

Route::post('/billing/webhook/stripe', [WebhookController::class, 'handleStripe'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
```

### Rate Limiting

```php
// Apply to tenant registration
Route::post('/tenant/register', [RegistrationController::class, 'register'])
    ->middleware('throttle:5,60'); // 5 requests per minute per IP

// Apply to API routes
Route::middleware('auth:api')->group(function () {
    Route::apiResource('leads', LeadController::class)
        ->middleware('throttle:60,1'); // 60 requests per minute per user
});
```

### Secure File Storage

```php
// Files stored outside web root
storage_path('app/public/tenants/{id}/branding/logo.png')

// Accessed via symbolic link
public_path('storage/tenants/{id}/branding/logo.png')

// Never store in public/ directly
// Never use user input in file paths without sanitization
```

### Session Security

```php
// Session configuration
'session' => [
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => 120,
    'expire_on_close' => false,
    'encrypt' => false,
    'files' => storage_path('framework/sessions'),
    'connection' => null,
    'table' => 'sessions',
    'store' => null,
    'lottery' => [2, 100],
    'cookie' => 'laravel_session',
    'path' => '/',
    'domain' => env('SESSION_DOMAIN', null),
    'secure' => env('SESSION_SECURE_COOKIE', null),
    'http_only' => true,
    'same_site' => 'lax',
],
```

### Password Security

```php
// User model handles password hashing automatically
$user->password = Hash::make('plain-text-password');
$user->save();

// Validation: Require strong passwords
'password' => [
    'required',
    'string',
    'min:12',
    'confirmed',
    'regex:/[a-z]/', // Must contain lowercase
    'regex:/[A-Z]/', // Must contain uppercase
    'regex:/[0-9]/', // Must contain number
    'regex:/[@$!%*#?&]/', // Must contain special char
],
```

### API Security

```php
// Require authentication
Route::middleware('auth:api')->group(function () {
    // API routes
});

// Token-based authentication (Laravel Sanctum)
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable {
    use HasApiTokens;
}

// Rate limiting
Route::middleware('auth:api')->group(function () {
    Route::apiResource('leads', LeadController::class)
        ->middleware('throttle:60,1');
});

// Tenant-scoped queries
Lead::all(); // Only current tenant's data
```

### Audit Logging

```php
// Log sensitive operations
use Illuminate\Support\Facades\Log;

Log::channel('audit')->info('Tenant switch', [
    'user_id' => auth()->id(),
    'from_tenant' => $fromTenant,
    'to_tenant' => $toTenant,
    'ip_address' => $request->ip(),
    'user_agent' => $request->userAgent(),
]);

// Configure dedicated audit log channel
'channels' => [
    'audit' => [
        'driver' => 'daily',
        'path' => storage_path('logs/audit.log'),
        'level' => 'info',
        'days' => 90,
    ],
],
```

### Security Headers

```php
// Add to middleware or .htaccess
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('Content-Security-Policy: default-src "self"');
```

---

## Troubleshooting

### Common Issues

#### "Tenant not found" Error

**Cause**: Tenant identification fails.

**Solutions**:
1. Verify tenant exists in database:
   ```php
   Tenant::where('subdomain', 'tenant1')->first();
   ```

2. Check domain/subdomain matching:
   ```php
   $tenant = Tenant::matchDomain('tenant1.example.com');
   ```

3. Verify identification strategy in config:
   ```php
   'identification' => 'domain_or_subdomain', // Try 'domain' or 'subdomain'
   ```

4. Check if request is to exempt route:
   ```php
   // config/tenant.php
   'exempt_routes' => ['installer*', 'admin/super-admin*'],
   ```

#### "Cross-tenant access denied" Error

**Cause**: User trying to access different tenant's data.

**Solutions**:
1. Verify user's tenant_id matches current tenant:
   ```php
   dd(auth()->user()->tenant_id, tenantId());
   ```

2. Check if user is super admin:
   ```php
   auth()->user()->isSuperAdmin(); // Should return true for cross-tenant access
   ```

3. Use `withoutTenantScope()` for super admin operations:
   ```php
   Lead::withoutTenantScope()->find($id);
   ```

#### "Quota exceeded" Error

**Cause**: Tenant reached resource limit.

**Solutions**:
1. Check current usage:
   ```php
   tenant_usage()->getUsagePercentages();
   ```

2. View which quota exceeded:
   ```php
   tenant_usage()->getExceededResource();
   ```

3. Upgrade tenant's subscription plan

4. Temporarily increase limits (if needed):
   ```php
   // In subscription plan
   $plan->update(['max_users' => null]); // Unlimited
   ```

#### Domain verification fails

**Cause**: DNS TXT record or HTML file not accessible.

**Solutions**:
1. **For DNS verification**:
   ```bash
   # Check TXT record exists
   dig txt-verification.crm.example.com TXT

   # Should return:
   # txt-verification.crm.example.com. 300 IN TXT "verification_token"
   ```

2. **For HTML verification**:
   ```bash
   # Check file is accessible
   curl https://crm.example.com/.well-known/tenant-verification.txt

   # Should return: verification_token
   ```

3. Wait for DNS propagation (can take up to 48 hours)

4. Check system logs for specific error:
   ```bash
   tail -f storage/logs/laravel.log
   ```

#### SSL certificate validation fails

**Cause**: Certificate invalid, expired, or mismatched.

**Solutions**:
1. Check certificate validity:
   ```bash
   openssl s_client -connect crm.example.com:443 -servername crm.example.com
   ```

2. Verify certificate matches domain
3. Check certificate expiration date
4. Ensure intermediate CA bundle included
5. For self-signed certificates, add to system's trusted CA store

See [CUSTOM_DOMAIN_SSL_REQUIREMENTS.md](CUSTOM_DOMAIN_SSL_REQUIREMENTS.md) for detailed SSL troubleshooting.

#### Billing webhook not received

**Cause**: Webhook URL incorrect or signature verification failed.

**Solutions**:
1. Verify webhook URL in payment gateway dashboard
2. Check webhook is accessible:
   ```bash
   curl -X POST https://your-crm.com/billing/webhook/stripe
   ```

3. Verify webhook secret in `.env`:
   ```bash
   STRIPE_WEBHOOK_SECRET=whsec_...
   PAYPAL_WEBHOOK_ID=...
   ```

4. Check webhook logging is enabled:
   ```bash
   BILLING_WEBHOOK_LOG=true
   ```

5. View webhook logs:
   ```bash
   tail -f storage/logs/laravel.log | grep webhook
   ```

#### Invitation email not sent

**Cause**: Mail configuration incorrect.

**Solutions**:
1. Check mail configuration in `.env`:
   ```bash
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.example.com
   MAIL_PORT=587
   MAIL_USERNAME=your-email@example.com
   MAIL_PASSWORD=your-password
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS=noreply@example.com
   MAIL_FROM_NAME="${APP_NAME}"
   ```

2. Test mail configuration:
   ```bash
   php artisan tinker
   >>> Mail::raw('Test email', function($msg) { $msg->to('test@example.com')->subject('Test'); });
   ```

3. Check mail log:
   ```bash
   tail -f storage/logs/laravel.log | grep mail
   ```

4. Verify queue worker running (if using queue):
   ```bash
   php artisan queue:work
   ```

#### Usage tracking not updating

**Cause**: Observer not registered or event not fired.

**Solutions**:
1. Verify observer registered:
   ```php
   // In TenantServiceProvider
   User::observe(TenantResourceObserver::class);
   ```

2. Check observer is listening to correct events:
   ```php
   public function created(User $user)
   {
       $this->usageTracker->increment('users');
   }
   ```

3. Recalculate usage manually:
   ```bash
   php artisan tenant:recalculate-usage --tenant-id=5
   ```

4. Check auto-recalculate enabled:
   ```php
   // config/tenant.php
   'usage_tracking' => [
       'auto_recalculate' => true,
   ],
   ```

#### Session lost between requests

**Cause**: Session domain configuration incorrect.

**Solutions**:
1. Check session domain in `.env`:
   ```bash
   SESSION_DOMAIN=.example.com // Note leading dot for wildcard
   ```

2. For subdomain-based multi-tenancy, use:
   ```bash
   SESSION_DOMAIN=.your-crm.com
   ```

3. Clear session cookies:
   ```bash
   php artisan session:flush
   ```

4. Verify session driver:
   ```bash
   SESSION_DRIVER=file # or redis, database, etc.
   ```

### Debug Mode

Enable debug mode to see detailed error messages:

```bash
# In .env
APP_DEBUG=true
APP_LOG_LEVEL=debug
```

**⚠️ WARNING**: Never enable debug mode in production!

### Logging

Check various log files:

```bash
# Laravel log
tail -f storage/logs/laravel.log

# Queue worker log (if using queues)
tail -f storage/logs/queue-worker.log

# Custom log channels
tail -f storage/logs/tenant.log
tail -f storage/logs/audit.log
```

### Database Queries

Log all queries to debug SQL issues:

```php
// In AppServiceProvider
use Illuminate\Support\Facades\DB;

public function boot()
{
    if (config('app.debug')) {
        DB::listen(function ($query) {
            Log::info('SQL', [
                'sql' => $query->sql,
                'bindings' => $query->bindings,
                'time' => $query->time,
            ]);
        });
    }
}
```

### Performance Issues

#### Slow queries due to tenant filtering

**Solution**: Add indexes:

```php
// Migration
Schema::table('leads', function (Blueprint $table) {
    $table->index(['tenant_id', 'created_at']);
    $table->index(['tenant_id', 'status']);
});
```

#### Cache not working

**Solution**: Verify cache configuration:

```bash
# In .env
CACHE_DRIVER=redis # or memcached

# Test cache
php artisan tinker
>>> Cache::put('test', 'value', 60);
>>> Cache::get('test'); // Should return 'value'
```

#### High memory usage

**Solution**: Use chunking for large queries:

```php
// BAD: Loads all records into memory
$leads = Lead::all(); // 100,000 records

// GOOD: Processes in chunks
Lead::chunk(1000, function ($leads) {
    foreach ($leads as $lead) {
        // Process lead
    }
});
```

### Getting Help

If you can't resolve the issue:

1. **Check Documentation**:
   - Read relevant docs in `packages/Webkul/Tenant/docs/`
   - Search existing issues

2. **Enable Debug Logging**:
   ```bash
   LOG_CHANNEL=daily
   LOG_LEVEL=debug
   ```

3. **Collect Information**:
   - Laravel version
   - PHP version
   - Database type and version
   - Error message
   - Steps to reproduce
   - Relevant log entries

4. **Contact Support**:
   - Email: support@your-crm.com
   - Submit ticket via admin panel
   - Include all collected information

---

## Additional Documentation

- [Tenant Authorization](TENANT_AUTHORIZATION.md) - Authorization system details
- [Tenant Settings Service](TENANT_SETTINGS_SERVICE.md) - Settings management
- [Billing Configuration](BILLING_CONFIGURATION.md) - Payment gateway setup
- [Custom Domain SSL Requirements](CUSTOM_DOMAIN_SSL_REQUIREMENTS.md) - SSL setup guide

---

## License

This multi-tenancy system is part of the Laravel CRM and follows the same license terms.

---

**Last Updated**: January 2026
**Version**: 1.0.0
