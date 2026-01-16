# Custom Domain & SSL Certificate Requirements

This document explains the SSL certificate requirements for using custom domains with the multi-tenant CRM system.

## Overview

When a tenant adds a custom domain, they must have a valid SSL certificate installed for HTTPS to work correctly. This document outlines the requirements and provides guidance on setting up SSL certificates.

## SSL Certificate Requirements

To use a custom domain with HTTPS, you must have a valid SSL certificate that meets the following requirements:

1. **Domain Match**: The certificate must be issued for the exact domain name (or include it via a wildcard/SAN certificate)
2. **Validity**: The certificate must be valid and not expired
3. **Installation**: The certificate must be correctly installed on the web server
4. **Chain**: The certificate must include intermediate certificates if required

## Automatic SSL Checking

The system automatically checks SSL certificates when:
- A new domain is added
- You click "Check SSL Certificate" for an existing domain
- SSL certificate status is displayed in the domain list

## SSL Status Indicators

The system displays the following SSL status indicators:

- **Valid**: SSL certificate is properly configured and not expiring soon
- **Expiring Soon**: SSL certificate is valid but will expire within 30 days
- **Expired**: SSL certificate has expired
- **Not Configured**: No SSL certificate detected for the domain

## Obtaining an SSL Certificate

### Option 1: Let's Encrypt (Free)

Let's Encrypt provides free SSL certificates that are trusted by all major browsers.

**Installation Steps:**
1. Install Certbot on your server
2. Run: `sudo certbot certonly --standalone -d yourdomain.com`
3. Follow the prompts to complete the installation
4. Configure your web server to use the generated certificates

**Recommended Tools:**
- Certbot: https://certbot.eff.org/
- Certbot plugins for various web servers (Nginx, Apache, etc.)

### Option 2: Commercial SSL Certificate

Commercial SSL certificates provide additional features like warranty and higher validation levels.

**Popular Providers:**
- DigiCert
- Comodo (Sectigo)
- GlobalSign
- Namecheap
- GoDaddy

**Types:**
- **Domain Validated (DV)**: Basic validation, quickest to obtain
- **Organization Validated (OV)**: Validates business identity
- **Extended Validation (EV)**: Highest validation, shows company name in browser

### Option 3: CloudFlare SSL

If you're using CloudFlare, you can use their free SSL certificate:

1. Add your domain to CloudFlare
2. Enable "Flexible SSL" or "Full SSL" in CloudFlare dashboard
3. Update your domain's nameservers to CloudFlare
4. SSL is automatically handled by CloudFlare

## Installing SSL Certificates

### Nginx Configuration

```nginx
server {
    listen 443 ssl http2;
    server_name yourdomain.com;

    ssl_certificate /path/to/fullchain.pem;
    ssl_certificate_key /path/to/privkey.pem;

    # Recommended SSL settings
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers on;
}
```

### Apache Configuration

```apache
<VirtualHost *:443>
    ServerName yourdomain.com
    DocumentRoot /var/www/html

    SSLEngine on
    SSLCertificateFile /path/to/cert.pem
    SSLCertificateKeyFile /path/to/privkey.pem
    SSLCertificateChainFile /path/to/chain.pem
</VirtualHost>
```

## Verification Methods

The system supports two domain ownership verification methods:

### 1. DNS TXT Record (Recommended)

**Steps:**
1. Add a TXT record to your domain's DNS configuration
2. Record name: `@` (or your domain name)
3. Record type: `TXT`
4. Record value: The verification token provided by the system

**Example:**
```
Name/Host: @
Type: TXT
Value: abc123def456...verification_token...
```

**Advantages:**
- Quick verification
- No server configuration required
- Works even if domain is not pointed to the server yet

### 2. HTTP File Verification

**Steps:**
1. Create a file at: `https://yourdomain.com/.well-known/tenant-verification/{token}`
2. File content: The verification token provided by the system
3. Ensure the file is publicly accessible

**Example:**
```
URL: https://yourdomain.com/.well-known/tenant-verification/abc123def456...
Content-Type: text/plain
Body: abc123def456...verification_token...
```

**Advantages:**
- No DNS access required
- Easy for users with only HTTP access

## Troubleshooting

### SSL Certificate Not Detected

**Possible Causes:**
1. SSL certificate not installed correctly
2. Certificate chain incomplete (missing intermediate certificates)
3. Domain not pointing to the correct server
4. Firewall blocking port 443

**Solutions:**
1. Verify SSL installation using: `openssl s_client -connect yourdomain.com:443`
2. Check certificate chain at: https://www.sslshopper.com/ssl-checker.html
3. Verify DNS A record points to your server
4. Check firewall rules allow HTTPS traffic

### Domain Verification Fails

**DNS Verification:**
- Ensure TXT record is added correctly
- Wait for DNS propagation (can take up to 48 hours, usually faster)
- Check for typos in the verification token
- Verify DNS record is visible: `dig TXT yourdomain.com`

**HTTP Verification:**
- Ensure file is created at correct path
- Check file permissions allow public access
- Verify server allows access to `.well-known` directory
- Test with: `curl https://yourdomain.com/.well-known/tenant-verification/{token}`

### SSL Certificate Expired

**Solutions:**
1. Renew your SSL certificate
2. For Let's Encrypt: `sudo certbot renew`
3. For commercial certificates: Purchase renewal from provider
4. Update certificate files on server
5. Reload/restart web server

## Security Best Practices

1. **Always Use HTTPS**: Redirect HTTP to HTTPS
2. **Keep Certificates Updated**: Set up auto-renewal (Let's Encrypt does this automatically)
3. **Use Strong Ciphers**: Configure modern SSL protocols (TLS 1.2+)
4. **Monitor Expiration**: Set alerts for certificate expiration
5. **Test Configuration**: Use SSL Labs test: https://www.ssllabs.com/ssltest/

## Domain Configuration Checklist

Before adding a custom domain to the system, ensure:

- [ ] Domain DNS A record points to your server IP
- [ ] SSL certificate is installed and valid
- [ ] HTTPS works when accessing the domain directly
- [ ] Firewall allows traffic on port 443
- [ ] Web server is configured to serve the CRM application
- [ ] Domain ownership can be verified (DNS or HTTP method)

## API Endpoints

The following API endpoints are available for domain management:

- `GET /admin/tenant/domains` - List all domains
- `POST /admin/tenant/domains` - Add a new domain
- `POST /admin/tenant/domains/{id}/verify` - Verify domain ownership
- `POST /admin/tenant/domains/{id}/set-primary` - Set domain as primary
- `POST /admin/tenant/domains/{id}/check-ssl` - Check SSL certificate
- `DELETE /admin/tenant/domains/{id}` - Delete a domain

## Support

For issues or questions related to custom domains and SSL certificates:

1. Check this documentation
2. Review system logs: `storage/logs/laravel.log`
3. Consult your hosting provider
4. Check SSL certificate status using online tools
5. Contact technical support with specific error messages

## Additional Resources

- [Let's Encrypt Documentation](https://letsencrypt.org/docs/)
- [Mozilla SSL Configuration Generator](https://ssl-config.mozilla.org/)
- [SSL Labs Server Test](https://www.ssllabs.com/ssltest/)
- [CloudFlare SSL Documentation](https://developers.cloudflare.com/ssl/)
