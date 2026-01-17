# Multi-Tenancy Configuration Examples

This document provides example configurations for common deployment scenarios, including web server configuration, DNS setup, SSL certificates, and environment variables.

## Table of Contents

1. [Web Server Configuration](#web-server-configuration)
2. [DNS Setup Examples](#dns-setup-examples)
3. [Environment Configurations](#environment-configurations)
4. [SSL Certificate Setup](#ssl-certificate-setup)
5. [Load Balancer Configuration](#load-balancer-configuration)
6. [Cloud Platform Deployment](#cloud-platform-deployment)

---

## Web Server Configuration

### Apache Configuration

#### Subdomain-Based Multi-Tenancy (Recommended)

```apache
<VirtualHost *:80>
    ServerName crm.example.com
    ServerAlias *.crm.example.com

    DocumentRoot /var/www/crm/public

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>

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
    SSLCertificateChainFile /etc/letsencrypt/live/crm.example.com/chain.pem

    # Security Headers
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Logging
    ErrorLog ${APACHE_LOG_DIR}/crm-error.log
    CustomLog ${APACHE_LOG_DIR}/crm-access.log combined
</VirtualHost>
```

#### Domain-Based Multi-Tenancy

```apache
<VirtualHost *:80>
    ServerName crm.example.com

    DocumentRoot /var/www/crm/public

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>

    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName crm.example.com

    DocumentRoot /var/www/crm/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/crm.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/crm.example.com/privkey.pem

    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-XSS-Protection "1; mode=block"

    <Directory /var/www/crm/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/crm-error.log
    CustomLog ${APACHE_LOG_DIR}/crm-access.log combined
</VirtualHost>

# Repeat VirtualHost blocks for each tenant domain
# Example: tenant1.example.com, tenant2.example.com
```

### Nginx Configuration

#### Subdomain-Based Multi-Tenancy (Recommended)

```nginx
# HTTP to HTTPS redirect
server {
    listen 80;
    server_name crm.example.com *.crm.example.com;

    return 301 https://$server_name$request_uri;
}

# HTTPS server
server {
    listen 443 ssl http2;
    server_name crm.example.com *.crm.example.com;

    root /var/www/crm/public;
    index index.php;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/crm.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/crm.example.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers 'ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384';
    ssl_prefer_server_ciphers on;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 10m;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # Logging
    access_log /var/log/nginx/crm-access.log;
    error_log /var/log/nginx/crm-error.log;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Laravel Front Controller
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }
}
```

#### Domain-Based Multi-Tenancy

```nginx
# Main domain
server {
    listen 443 ssl http2;
    server_name crm.example.com;

    # Same configuration as above
    # ...
}

# Tenant domains
server {
    listen 443 ssl http2;
    server_name tenant1.example.com;

    root /var/www/crm/public;
    index index.php;

    # Same SSL, security, and PHP configuration
    # ...
}

# Repeat for each tenant domain
```

#### With Load Balancer (Nginx as Reverse Proxy)

```nginx
upstream php_backend {
    server 127.0.0.1:9000;
    server 127.0.0.1:9001;
}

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
        try_files $uri =404;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass php_backend;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## DNS Setup Examples

### Subdomain-Based (Recommended)

#### Wildcard DNS Record

Add a single wildcard record to support unlimited subdomains:

```
; BIND zone file
*.crm.example.com.  3600  IN  A  192.0.2.1

; Or with CNAME
*.crm.example.com.  3600  IN  CNAME  crm.example.com.
```

#### Cloudflare DNS

1. Go to DNS settings
2. Add new record:
   - **Type**: CNAME
   - **Name**: `*`
   - **Target**: `crm.example.com`
   - **Proxy status**: DNS only (recommended for SSL)
   - **TTL**: Auto

#### AWS Route 53

1. Go to Hosted Zones
2. Create record set:
   - **Record name**: `*.crm`
   - **Record type**: CNAME
   - **Value**: `crm.example.com`
   - **Routing policy**: Simple
   - **TTL**: 300

#### Google Cloud DNS

1. Go to Cloud DNS
2. Create record set:
   - **DNS Name**: `*.crm.example.com.`
   - **Resource Record Type**: CNAME
   - **TTL**: 300
   - **Data**: `crm.example.com`

### Domain-Based

#### Individual A Records

Add individual records for each tenant:

```
; BIND zone file
crm.example.com.        3600  IN  A  192.0.2.1
tenant1.example.com.    3600  IN  A  192.0.2.1
tenant2.example.com.    3600  IN  A  192.0.2.1
```

#### Custom Domain Setup

For tenants who want custom domains:

**Option A: CNAME to Tenant Subdomain**

```
crm.tenantcompany.com.  3600  IN  CNAME  tenant1.crm.example.com.
```

**Option B: A Record to Same IP**

```
crm.tenantcompany.com.  3600  IN  A  192.0.2.1
```

**Option C: TXT Verification Record** (for domain verification)

```
txt-verification.crm.tenantcompany.com.  300  IN  TXT  "verification_token_from_system"
```

### DNS Propagation

After making DNS changes, check propagation:

```bash
# Check from your machine
dig crm.example.com
dig tenant1.crm.example.com

# Check from multiple locations
# Use online tool: https://www.whatsmydns.net/

# Force local DNS cache flush (Linux)
sudo systemd-resolve --flush-caches

# macOS
sudo dscacheutil -flushcache; sudo killall -HUP mDNSResponder

# Windows
ipconfig /flushdns
```

---

## Environment Configurations

### Development Environment

```env
APP_NAME="Laravel CRM"
APP_ENV=local
APP_KEY=base64:your-app-key
APP_DEBUG=true
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_dev
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Tenant Configuration
TENANT_IDENTIFICATION=domain_or_subdomain
TENANT_CENTRAL_DOMAIN=http://localhost:8000
TENANT_DATABASE_STRATEGY=single
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Provisioning
TENANT_REGISTRATION_ENABLED=true
TENANT_VERIFICATION_REQUIRED=false
TENANT_DEFAULT_PLAN=free

# Caching
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=60

# Quotas
QUOTA_ENFORCEMENT_ENABLED=false
QUOTA_SOFT_MODE=true

# Billing (Development - Test Mode)
STRIPE_KEY=pk_test_xxx
STRIPE_SECRET=sk_test_xxx
STRIPE_WEBHOOK_SECRET=
STRIPE_CURRENCY=usd
BILLING_DEFAULT_GATEWAY=stripe
BILLING_WEBHOOKS_ENABLED=false

# Mail (Development)
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"
```

### Staging Environment

```env
APP_NAME="Laravel CRM - Staging"
APP_ENV=staging
APP_KEY=base64:your-app-key
APP_DEBUG=false
APP_URL=https://staging.example.com

LOG_CHANNEL=stack
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=staging-db.example.com
DB_PORT=3306
DB_DATABASE=crm_staging
DB_USERNAME=crm_staging
DB_PASSWORD=secure-staging-password

BROADCAST_DRIVER=pusher
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Tenant Configuration
TENANT_IDENTIFICATION=subdomain
TENANT_CENTRAL_DOMAIN=https://staging.example.com
TENANT_DATABASE_STRATEGY=single
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Provisioning
TENANT_REGISTRATION_ENABLED=false
TENANT_VERIFICATION_REQUIRED=true
TENANT_DEFAULT_PLAN=pro

# Caching
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=60

# Quotas
QUOTA_ENFORCEMENT_ENABLED=true
QUOTA_SOFT_MODE=true

# Billing (Testing)
STRIPE_KEY=pk_test_xxx
STRIPE_SECRET=sk_test_xxx
STRIPE_WEBHOOK_SECRET=whsec_test_xxx
STRIPE_CURRENCY=usd
BILLING_DEFAULT_GATEWAY=stripe
BILLING_WEBHOOKS_ENABLED=true
BILLING_WEBHOOK_VERIFY_SIGNATURE=true

# Mail (Testing)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@staging.example.com
MAIL_FROM_NAME="${APP_NAME}"
```

### Production Environment

```env
APP_NAME="Laravel CRM"
APP_ENV=production
APP_KEY=base64:your-app-key
APP_DEBUG=false
APP_URL=https://crm.example.com

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAYS=14

DB_CONNECTION=mysql
DB_HOST=prod-db.example.com
DB_PORT=3306
DB_DATABASE=crm_production
DB_USERNAME=crm_production
DB_PASSWORD=very-secure-production-password

BROADCAST_DRIVER=pusher
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_DOMAIN=.example.com
REDIS_HOST=redis-cluster.example.com
REDIS_PASSWORD=secure-redis-password
REDIS_PORT=6379
REDIS_DB=0

# Tenant Configuration
TENANT_IDENTIFICATION=subdomain
TENANT_CENTRAL_DOMAIN=https://crm.example.com
TENANT_DATABASE_STRATEGY=single
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Middleware
TENANT_IDENTIFICATION_ENABLED=true
TENANT_SWITCHING_ENABLED=true

# Provisioning
TENANT_REGISTRATION_ENABLED=true
TENANT_VERIFICATION_REQUIRED=true
TENANT_DEFAULT_PLAN=free

# Caching
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=1440

# Quotas
QUOTA_ENFORCEMENT_ENABLED=true
QUOTA_SOFT_MODE=false
QUOTA_GRACE_PERIOD_DAYS=7

# Billing (Production)
STRIPE_KEY=pk_live_xxx
STRIPE_SECRET=sk_live_xxx
STRIPE_WEBHOOK_SECRET=whsec_live_xxx
STRIPE_CURRENCY=usd
PAYPAL_CLIENT_ID=live-paypal-client-id
PAYPAL_SECRET=live-paypal-secret
PAYPAL_MODE=live
BILLING_DEFAULT_GATEWAY=stripe
BILLING_WEBHOOKS_ENABLED=true
BILLING_WEBHOOK_VERIFY_SIGNATURE=true
BILLING_WEBHOOK_LOG=true
BILLING_AUTO_GENERATE_INVOICES=true

# Subscription Billing
BILLING_DEFAULT_TRIAL_DAYS=14
BILLING_GRACE_PERIOD_DAYS=7
BILLING_PRORATE=true
BILLING_CANCEL_AT_PERIOD_END=true
BILLING_RETRY_PAYMENTS=true
BILLING_MAX_RETRY_ATTEMPTS=3
BILLING_RETRY_INTERVAL_DAYS=3

# Mail (Production)
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=SG.sendgrid-api-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"

# Security
APP_FORCE_HTTPS=true

# Performance
CONFIG_CACHE=true
ROUTE_CACHE=true
VIEW_CACHE=true

# Scheduler (Run via crontab)
# * * * * * cd /var/www/crm && php artisan schedule:run >> /dev/null 2>&1
```

### High-Availability Production Environment

```env
APP_NAME="Laravel CRM - HA"
APP_ENV=production
APP_KEY=base64:your-app-key
APP_DEBUG=false
APP_URL=https://crm.example.com

LOG_CHANNEL=daily
LOG_LEVEL=error
LOG_DAYS=30

# Database (Master-Slave)
DB_CONNECTION=mysql_read_write
DB_HOST_WRITE=db-master.example.com
DB_HOST_READ=db-slave1.example.com,db-slave2.example.com
DB_PORT=3306
DB_DATABASE=crm_production
DB_USERNAME=crm_production
DB_PASSWORD=very-secure-password

# Cache Cluster (Redis Sentinel)
CACHE_DRIVER=redis
REDIS_CLIENT=redis-sentinel
REDIS_SENTINEL=sentinel1:26379,sentinel2:26379,sentinel3:26379
REDIS_SENTINEL_MASTER=mymaster
REDIS_PASSWORD=secure-redis-password

# Queue (Redis with multiple workers)
QUEUE_CONNECTION=redis
QUEUE_DRIVER=redis

# Session (Redis)
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_DOMAIN=.example.com
REDIS_PASSWORD=secure-redis-password

# Horizon (Queue Management)
HORIZON_MEMORY=256
HORIZON_PREFIX=crm-horizon:

# Tenant Configuration
TENANT_IDENTIFICATION=subdomain
TENANT_CENTRAL_DOMAIN=https://crm.example.com
TENANT_DATABASE_STRATEGY=single
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=1440

# Quotas
QUOTA_ENFORCEMENT_ENABLED=true
QUOTA_SOFT_MODE=false

# Billing
STRIPE_KEY=pk_live_xxx
STRIPE_SECRET=sk_live_xxx
STRIPE_WEBHOOK_SECRET=whsec_live_xxx
BILLING_DEFAULT_GATEWAY=stripe
BILLING_WEBHOOKS_ENABLED=true

# Mail (SparkPost)
MAIL_MAILER=sparkpost
MAIL_SPARKPOST_SECRET=sparkpost-api-key
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="${APP_NAME}"

# Monitoring (Sentry)
SENTRY_LARAVEL_DSN=https://xxx@sentry.io/xxx
SENTRY_TRACES_SAMPLE_RATE=0.1

# Performance
CONFIG_CACHE=true
ROUTE_CACHE=true
VIEW_CACHE=true
OPCACHE_ENABLED=true
```

---

## SSL Certificate Setup

### Let's Encrypt (Free, Recommended)

#### Automated Setup with Certbot

```bash
# Install Certbot
sudo apt-get update
sudo apt-get install certbot python3-certbot-nginx

# For Apache
sudo apt-get install certbot python3-certbot-apache

# Obtain certificate for wildcard domain
sudo certbot certonly --manual --preferred-challenges dns \
  -d "*.crm.example.com" \
  -d "crm.example.com"

# Follow instructions to add DNS TXT record
# Example:
# _acme-challenge.crm.example.com. 300 IN TXT "verification_token"

# For single domain
sudo certbot --apache -d crm.example.com
# or
sudo certbot --nginx -d crm.example.com

# Auto-renewal (already configured by Certbot)
sudo certbot renew --dry-run
```

#### Manual DNS Verification

```bash
# Request certificate
sudo certbot certonly --manual --preferred-challenges dns \
  --server https://acme-v02.api.letsencrypt.org/directory \
  -d "*.crm.example.com" -d "crm.example.com"

# Add TXT record to your DNS
_acme-challenge.crm.example.com. 300 IN TXT "verification_token_from_certbot"

# Wait for DNS propagation (dig command to verify)
dig _acme-challenge.crm.example.com TXT

# Press Enter in certbot to continue
# Certificate issued to: /etc/letsencrypt/live/crm.example.com/
```

#### Auto-Renewal Setup

```bash
# Test auto-renewal
sudo certbot renew --dry-run

# View cron job
sudo crontab -l
# Should already have:
# 0 */12 * * * root test -x /usr/bin/certbot -a \! -d /run/systemd/system && perl -e 'sleep int(rand(3600))' && certbot -q renew

# Manual renewal
sudo certbot renew
```

### Commercial SSL Certificate

#### Generate CSR (Certificate Signing Request)

```bash
# Generate private key
openssl genrsa -out crm.example.com.key 2048

# Generate CSR
openssl req -new -key crm.example.com.key -out crm.example.com.csr

# You'll be asked for:
# Country Name (2 letter code): US
# State or Province Name: California
# Locality Name: San Francisco
# Organization Name: Your Company
# Organizational Unit Name: IT
# Common Name: *.crm.example.com (for wildcard) or crm.example.com
# Email Address: admin@example.com
# A challenge password: (leave blank)
# An optional company name: (leave blank)

# Submit CSR to your CA (Certificate Authority)
# They will provide:
# - Server certificate (crt)
# - Intermediate certificate (ca-bundle)
```

#### Install Commercial Certificate

**Apache**:

```bash
# Copy certificates
sudo cp crm.example.com.crt /etc/ssl/certs/
sudo cp crm.example.com.key /etc/ssl/private/
sudo cp ca-bundle.crt /etc/ssl/certs/

# Update VirtualHost
SSLCertificateFile /etc/ssl/certs/crm.example.com.crt
SSLCertificateKeyFile /etc/ssl/private/crm.example.com.key
SSLCertificateChainFile /etc/ssl/certs/ca-bundle.crt

# Restart Apache
sudo systemctl restart apache2
```

**Nginx**:

```bash
# Combine certificates
cat crm.example.com.crt ca-bundle.crt > /etc/ssl/certs/crm.example.com.chained.crt

# Copy private key
cp crm.example.com.key /etc/ssl/private/

# Update server block
ssl_certificate /etc/ssl/certs/crm.example.com.chained.crt;
ssl_certificate_key /etc/ssl/private/crm.example.com.key;

# Restart Nginx
sudo systemctl restart nginx
```

### Self-Signed Certificate (Development Only)

```bash
# Generate self-signed certificate
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/ssl/private/crm-selfsigned.key \
  -out /etc/ssl/certs/crm-selfsigned.crt

# Configure web server to use these files
# Browser will show security warning (expected for self-signed)
```

### Tenant-Specific SSL (Custom Domains)

For tenants using custom domains:

#### Let's Encrypt for Each Tenant

```bash
# Run Certbot for each custom domain
sudo certbot --apache -d crm.tenant1.com
sudo certbot --apache -d crm.tenant2.com

# Certs stored in:
# /etc/letsencrypt/live/crm.tenant1.com/
# /etc/letsencrypt/live/crm.tenant2.com/
```

#### Upload Certificate via Admin Panel

Tenants can upload certificates in admin panel:

1. Navigate to Settings → Domains
2. Click "Edit" on domain
3. Upload files:
   - Certificate file (.crt or .pem)
   - Private key (.key)
   - CA Bundle (.crt or .pem) - optional
4. Click "Save SSL"

System validates and configures SSL for that domain.

---

## Load Balancer Configuration

### HAProxy Configuration

```
frontend crm_frontend
    bind *:80
    bind *:443 ssl crt /etc/haproxy/certs/crm.example.com.pem
    redirect scheme https if !{ ssl_fc }
    default_backend crm_backend

backend crm_backend
    balance roundrobin
    option forwardfor
    option httpchk HEAD / HTTP/1.1\r\nHost:\ localhost

    server web1 10.0.0.1:80 check
    server web2 10.0.0.2:80 check
    server web3 10.0.0.3:80 check

# Wildcard SSL certificate
# /etc/haproxy/certs/crm.example.com.pem contains:
# -----BEGIN PRIVATE KEY-----
# [Private Key Content]
# -----END PRIVATE KEY-----
# -----BEGIN CERTIFICATE-----
# [Certificate Content]
# -----END CERTIFICATE-----
```

### AWS ELB (Application Load Balancer)

```json
{
  "LoadBalancerName": "crm-lb",
  "Subnets": ["subnet-1", "subnet-2"],
  "SecurityGroups": ["sg-1"],
  "Listeners": [
    {
      "Protocol": "HTTPS",
      "Port": 443,
      "InstanceProtocol": "HTTP",
      "InstancePort": 80,
      "SSLCertificateId": "arn:aws:acm:us-east-1:123456789:certificate/abc123"
    }
  ],
  "HealthCheck": {
    "Target": "HTTP:80/health",
    "HealthyThreshold": 2,
    "UnhealthyThreshold": 3,
    "Interval": 30,
    "Timeout": 5,
    "Path": "/health"
  }
}
```

### Cloud Load Balancer (Google Cloud)

```yaml
# Forwarding rule
name: crm-https-lb
region: us-central1
IPProtocol: TCP
loadBalancingScheme: EXTERNAL
portRange: 443
target: https-target-proxy

# Target proxy
name: crm-https-proxy
urlMap: crm-url-map
sslCertificates:
  - https-ssl-cert

# SSL certificate
name: crm-ssl-cert
type: MANAGED
managed:
  domains:
    - crm.example.com
    - "*.crm.example.com"
```

---

## Cloud Platform Deployment

### Docker Configuration

```dockerfile
# Dockerfile
FROM php:8.0-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy application files
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage

# Expose port 9000
EXPOSE 9000

CMD ["php-fpm"]
```

```yaml
# docker-compose.yml
version: '3.8'

services:
  app:
    build: .
    container_name: crm-app
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
    networks:
      - crm-network

  nginx:
    image: nginx:alpine
    container_name: crm-nginx
    restart: unless-stopped
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./:/var/www
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf
      - ./docker/nginx/ssl:/etc/nginx/ssl
    depends_on:
      - app
    networks:
      - crm-network

  db:
    image: mysql:8.0
    container_name: crm-db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: crm
      MYSQL_ROOT_PASSWORD: root_password
      MYSQL_USER: crm_user
      MYSQL_PASSWORD: crm_password
    volumes:
      - dbdata:/var/lib/mysql
    networks:
      - crm-network

  redis:
    image: redis:alpine
    container_name: crm-redis
    restart: unless-stopped
    networks:
      - crm-network

  queue:
    build: .
    container_name: crm-queue
    restart: unless-stopped
    command: php artisan queue:work --sleep=3 --tries=3
    volumes:
      - ./:/var/www
    depends_on:
      - app
      - redis
    networks:
      - crm-network

networks:
  crm-network:
    driver: bridge

volumes:
  dbdata:
```

### Kubernetes Configuration

```yaml
# deployment.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: crm-app
spec:
  replicas: 3
  selector:
    matchLabels:
      app: crm
  template:
    metadata:
      labels:
        app: crm
    spec:
      containers:
      - name: crm
        image: your-registry/crm:latest
        ports:
        - containerPort: 9000
        env:
        - name: APP_ENV
          value: "production"
        - name: DB_HOST
          valueFrom:
            configMapKeyRef:
              name: crm-config
              key: db_host
        volumeMounts:
        - name: storage
          mountPath: /var/www/storage
      volumes:
      - name: storage
        persistentVolumeClaim:
          claimName: crm-storage-pvc

---
apiVersion: v1
kind: Service
metadata:
  name: crm-service
spec:
  selector:
    app: crm
  ports:
  - protocol: TCP
    port: 80
    targetPort: 9000
  type: LoadBalancer
```

```yaml
# ingress.yaml
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  name: crm-ingress
  annotations:
    cert-manager.io/cluster-issuer: "letsencrypt-prod"
    nginx.ingress.kubernetes.io/proxy-body-size: "100M"
spec:
  tls:
  - hosts:
    - crm.example.com
    - "*.crm.example.com"
    secretName: crm-tls
  rules:
  - host: crm.example.com
    http:
      paths:
      - path: /
        pathType: Prefix
        backend:
          service:
            name: crm-service
            port:
              number: 80
  - host: "*.crm.example.com"
    http:
      paths:
      - path: /
        pathType: Prefix
        backend:
          service:
            name: crm-service
            port:
              number: 80
```

### AWS Elastic Beanstalk

```json
{
  "AWSEBDockerrunVersion": "1",
  "Image": {
    "Name": "your-registry/crm:latest",
    "Update": "true"
  },
  "Ports": [
    {
      "ContainerPort": "9000",
      "HostPort": "80"
    }
  ],
  "Logging": "/var/log/nginx",
  "Environment": [
    {
      "Name": "APP_ENV",
      "Value": "production"
    },
    {
      "Name": "TENANT_CENTRAL_DOMAIN",
      "Value": "https://crm.elasticbeanstalk.com"
    }
  ]
}
```

---

## Performance Tuning

### PHP-FPM Optimization

```ini
; /etc/php/8.0/fpm/pool.d/www.conf

; Process manager
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500

; Performance
request_terminate_timeout = 300
slowlog = /var/log/php-fpm/slow.log
request_slowlog_timeout = 10s
```

### OPcache Configuration

```ini
; /etc/php/8.0/fpm/conf.d/10-opcache.ini

opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
opcache.validate_timestamps=0
```

### MySQL Optimization

```ini
; /etc/mysql/mysql.conf.d/mysqld.cnf

[mysqld]
# InnoDB
innodb_buffer_pool_size = 2G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
innodb_flush_method = O_DIRECT

# Query Cache (MySQL 5.7 and below)
query_cache_size = 256M
query_cache_type = 1

# Connections
max_connections = 200
connect_timeout = 5

# Slow Query Log
slow_query_log = 1
long_query_time = 2
```

---

## Monitoring Setup

### New Relic Integration

```bash
# Install New Relic agent
sudo apt-get install newrelic-php5-common

# Configure
sudo newrelic-install install
sudo systemctl restart php8.0-fpm
```

### DataDog Integration

```bash
# Install DataDog agent
DD_API_KEY=your-api-key bash -c "$(curl -L https://raw.githubusercontent.com/DataDog/datadog-agent/master/cmd/agent/install_script.sh)"

# Configure PHP tracing
echo "extension=ddtrace.so" > /etc/php/8.0/fpm/conf.d/20-ddtrace.ini
sudo systemctl restart php8.0-fpm
```

---

## Backup Strategies

### Database Backup Script

```bash
#!/bin/bash
# backup-db.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/mysql"
DB_NAME="crm_production"
DB_USER="crm_production"
DB_PASS="password"

mkdir -p $BACKUP_DIR

mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/crm_$DATE.sql.gz

# Keep last 30 days
find $BACKUP_DIR -name "crm_*.sql.gz" -mtime +30 -delete

# Upload to S3
aws s3 cp $BACKUP_DIR/crm_$DATE.sql.gz s3://your-backup-bucket/mysql/
```

### Full Backup Script

```bash
#!/bin/bash
# backup-full.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/full"

mkdir -p $BACKUP_DIR

# Database
mysqldump -u user -ppass crm | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Files
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/crm/storage/app

# Upload
aws s3 sync $BACKUP_DIR s3://your-backup-bucket/full/$DATE/

# Cleanup old backups (30 days)
find $BACKUP_DIR -name "*.gz" -mtime +30 -delete
```

---

## Additional Resources

- [Apache Documentation](https://httpd.apache.org/docs/)
- [Nginx Documentation](https://nginx.org/en/docs/)
- [Let's Encrypt Documentation](https://letsencrypt.org/docs/)
- [Docker Documentation](https://docs.docker.com/)
- [Kubernetes Documentation](https://kubernetes.io/docs/)
- [Laravel Deployment](https://laravel.com/docs/deployment)

---

**Last Updated**: January 2026
**Version**: 1.0.0
