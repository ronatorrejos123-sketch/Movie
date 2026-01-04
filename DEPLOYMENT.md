# 🚀 Production Deployment Checklist

## Pre-Deployment

### 1. Configuration
- [ ] Set `DEBUG_MODE` to `false` in `includes/config.php`
- [ ] Update `SITE_URL` to production domain
- [ ] Update `SITE_NAME` and `SITE_EMAIL`
- [ ] Set strong database password
- [ ] Secure TMDB and YouTube API keys
- [ ] Configure email settings (if applicable)

### 2. Security
- [ ] Change default admin password
- [ ] Remove or secure `create-icons.php`
- [ ] Set `chmod 600` on `includes/config.php`
- [ ] Set proper directory permissions:
  ```bash
  chmod 755 cache logs assets/images/uploads
  chmod 644 *.php
  chmod 600 includes/config.php
  ```
- [ ] Review and update .htaccess security headers
- [ ] Enable HTTPS redirect in .htaccess
- [ ] Set secure session cookie settings

### 3. Database
- [ ] Create production database
- [ ] Use strong database credentials
- [ ] Run `includes/setup.php` on production
- [ ] Create database backup schedule
- [ ] Set up database user with minimal privileges
- [ ] Test database connection

### 4. Server Setup
- [ ] Install required PHP extensions
- [ ] Configure PHP settings (memory_limit, max_execution_time)
- [ ] Set up SSL/TLS certificate
- [ ] Configure web server (Apache/Nginx)
- [ ] Enable gzip compression
- [ ] Set up firewall rules
- [ ] Configure error logging

## Deployment Steps

### Apache Deployment

1. **Upload Files**
   ```bash
   # Using SCP
   scp -r moviestream/ user@server:/var/www/html/
   
   # Or using FTP/SFTP
   # Upload entire directory
   ```

2. **Set Permissions**
   ```bash
   cd /var/www/html/moviestream
   sudo chown -R www-data:www-data .
   chmod 755 cache logs assets/images/uploads
   chmod 600 includes/config.php
   ```

3. **Configure Apache**
   ```bash
   # Enable mod_rewrite
   sudo a2enmod rewrite
   sudo a2enmod headers
   sudo a2enmod deflate
   sudo a2enmod expires
   
   # Restart Apache
   sudo systemctl restart apache2
   ```

4. **Virtual Host (Optional)**
   ```apache
   <VirtualHost *:80>
       ServerName moviestream.com
       DocumentRoot /var/www/html/moviestream
       
       <Directory /var/www/html/moviestream>
           AllowOverride All
           Require all granted
       </Directory>
       
       ErrorLog ${APACHE_LOG_DIR}/moviestream_error.log
       CustomLog ${APACHE_LOG_DIR}/moviestream_access.log combined
   </VirtualHost>
   ```

### Nginx Deployment

1. **Upload Files** (same as Apache)

2. **Configure Nginx**
   ```nginx
   server {
       listen 80;
       server_name moviestream.com;
       root /var/www/html/moviestream;
       index index.php;
       
       # Security headers
       add_header X-Frame-Options "SAMEORIGIN" always;
       add_header X-Content-Type-Options "nosniff" always;
       add_header X-XSS-Protection "1; mode=block" always;
       
       # Protect sensitive directories
       location ~ ^/(includes|logs|cache|api)/ {
           deny all;
           return 403;
       }
       
       # Main location
       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }
       
       # PHP handling
       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
           fastcgi_index index.php;
           fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
           include fastcgi_params;
       }
       
       # Static files caching
       location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2|ttf)$ {
           expires 30d;
           add_header Cache-Control "public, immutable";
       }
   }
   ```

3. **Test and Reload**
   ```bash
   sudo nginx -t
   sudo systemctl reload nginx
   ```

### SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache  # For Apache
# OR
sudo apt install certbot python3-certbot-nginx   # For Nginx

# Get certificate
sudo certbot --apache -d moviestream.com  # For Apache
# OR
sudo certbot --nginx -d moviestream.com   # For Nginx

# Auto-renewal test
sudo certbot renew --dry-run
```

## Post-Deployment

### 1. Verification
- [ ] Access homepage - should load correctly
- [ ] Test admin login - change default password
- [ ] Import a test movie from TMDB
- [ ] Test video playback on all servers
- [ ] Test on mobile devices
- [ ] Check PWA installation works
- [ ] Verify SSL certificate (https)
- [ ] Test search functionality
- [ ] Check error logging works

### 2. Performance Optimization

**Enable Production Mode**
```php
// includes/config.php
define('DEBUG_MODE', false);
define('ENABLE_CACHE', true);
```

**PHP Optimization**
```ini
; php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60
```

**Database Optimization**
```sql
-- Run after importing movies
OPTIMIZE TABLE movies;
OPTIMIZE TABLE api_cache;
ANALYZE TABLE movies;
```

### 3. Monitoring Setup

**Error Monitoring**
```bash
# Watch error logs
tail -f logs/error_*.log
tail -f logs/api_*.log
```

**Server Monitoring**
- [ ] Set up uptime monitoring (UptimeRobot, Pingdom)
- [ ] Configure error alerts
- [ ] Monitor disk space
- [ ] Monitor database size
- [ ] Track API usage

### 4. Backup Setup

**Daily Database Backup**
```bash
#!/bin/bash
# backup-db.sh
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u moviestream -p movie_platform > backup_$DATE.sql
gzip backup_$DATE.sql

# Keep only last 7 days
find . -name "backup_*.sql.gz" -mtime +7 -delete
```

**Cron Job**
```bash
# crontab -e
0 2 * * * /path/to/backup-db.sh
```

**Files Backup**
```bash
# Backup important files
tar -czf moviestream_backup_$(date +%Y%m%d).tar.gz \
    includes/config.php \
    cache/ \
    logs/ \
    assets/images/uploads/
```

### 5. Maintenance Tasks

**Daily**
- [ ] Check error logs
- [ ] Monitor server resources
- [ ] Check database size

**Weekly**
- [ ] Clear old cache entries
- [ ] Review admin logs
- [ ] Test movie playback
- [ ] Check streaming servers status

**Monthly**
- [ ] Update PHP/MySQL
- [ ] Review and update movies
- [ ] Check SSL certificate expiry
- [ ] Full system backup
- [ ] Performance audit

## Performance Tuning

### CDN Setup (Optional)
- [ ] Set up CDN (Cloudflare, AWS CloudFront)
- [ ] Configure CDN for static assets
- [ ] Update asset URLs to use CDN
- [ ] Enable CDN caching rules

### Caching
- [ ] Enable OPcache for PHP
- [ ] Configure MySQL query cache
- [ ] Set up Redis/Memcached (optional)
- [ ] Configure browser caching
- [ ] Enable service worker caching

### Database Indexing
```sql
-- Verify indexes exist
SHOW INDEX FROM movies;
SHOW INDEX FROM api_cache;

-- Add custom indexes if needed
CREATE INDEX idx_custom ON movies (column_name);
```

## Security Hardening

### File Permissions
```bash
# Strict permissions for production
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod 600 includes/config.php
chmod 755 cache logs assets/images/uploads
```

### Hide PHP Version
```ini
; php.ini
expose_php = Off
```

### Disable Directory Listing
```apache
# .htaccess
Options -Indexes
```

### WAF (Web Application Firewall)
- [ ] Configure ModSecurity (optional)
- [ ] Set up fail2ban
- [ ] Configure rate limiting
- [ ] Enable DDoS protection

## Testing Checklist

### Functionality Testing
- [ ] Homepage loads correctly
- [ ] Search works properly
- [ ] Pagination functions
- [ ] Movie details page works
- [ ] Video player loads and plays
- [ ] All streaming servers work
- [ ] Admin login successful
- [ ] Movie import from TMDB works
- [ ] Admin CRUD operations work

### Cross-Browser Testing
- [ ] Chrome (desktop & mobile)
- [ ] Firefox (desktop & mobile)
- [ ] Safari (desktop & mobile)
- [ ] Edge
- [ ] Opera

### Device Testing
- [ ] Desktop (1920x1080)
- [ ] Laptop (1366x768)
- [ ] Tablet (768x1024)
- [ ] Mobile (375x667)
- [ ] Large screens (4K)

### Performance Testing
- [ ] Page load time < 3s
- [ ] Lighthouse score > 90
- [ ] Mobile performance good
- [ ] Images load properly
- [ ] No console errors

## Troubleshooting

### Common Issues

**500 Internal Server Error**
- Check error logs
- Verify file permissions
- Check .htaccess syntax
- Review PHP error log

**Database Connection Error**
- Verify database credentials
- Check MySQL is running
- Test connection manually
- Check firewall rules

**Assets Not Loading**
- Check file permissions
- Verify file paths
- Check .htaccess rewrite rules
- Clear browser cache

**Movies Not Playing**
- Check streaming servers status
- Verify TMDB IDs
- Test different servers
- Check browser console

## Rollback Plan

If something goes wrong:

1. **Database Rollback**
   ```bash
   mysql -u moviestream -p movie_platform < backup_YYYYMMDD.sql
   ```

2. **Files Rollback**
   ```bash
   tar -xzf moviestream_backup_YYYYMMDD.tar.gz
   ```

3. **Config Rollback**
   ```bash
   cp includes/config.backup.php includes/config.php
   ```

## Launch Checklist

Final checks before going live:

- [ ] All tests pass
- [ ] SSL certificate valid
- [ ] Backups configured
- [ ] Monitoring set up
- [ ] Error logging working
- [ ] Admin password changed
- [ ] Debug mode disabled
- [ ] Performance optimized
- [ ] Security hardened
- [ ] Documentation ready

## Post-Launch

- [ ] Monitor error logs closely
- [ ] Watch server resources
- [ ] Test from different locations
- [ ] Collect user feedback
- [ ] Optimize based on usage
- [ ] Plan regular updates

---

**You're ready to deploy! 🚀**

Good luck with your movie streaming platform!
