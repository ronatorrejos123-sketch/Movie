# MovieStream - Installation Guide

## System Requirements

- **PHP**: 7.4 or higher (8.0+ recommended)
- **MySQL**: 5.7 or higher / MariaDB 10.3+
- **Apache/Nginx**: With mod_rewrite enabled
- **Extensions Required**:
  - PDO
  - PDO_MySQL
  - cURL
  - JSON
  - mbstring
  - OpenSSL
  - GD (for image manipulation)

## Installation Steps

### 1. Clone or Download the Project

```bash
git clone <repository-url> moviestream
cd moviestream
```

### 2. Set Up Database

Create a MySQL database:

```sql
CREATE DATABASE movie_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'moviestream_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON movie_platform.* TO 'moviestream_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Configure Database Connection

Edit `includes/config.php` and update the database settings:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_platform');
define('DB_USER', 'moviestream_user');
define('DB_PASS', 'your_secure_password');
```

### 4. API Keys Configuration

#### TMDB API Key (Required)
1. Sign up at https://www.themoviedb.org/
2. Go to Settings → API → Request API Key
3. Add your key to `includes/config.php`:
```php
define('TMDB_API_KEY', 'your_tmdb_api_key_here');
```

#### YouTube API Key (Optional but Recommended)
1. Go to https://console.cloud.google.com/
2. Create a new project
3. Enable YouTube Data API v3
4. Create credentials (API Key)
5. Add to `includes/config.php`:
```php
define('YOUTUBE_API_KEY', 'your_youtube_api_key_here');
```

### 5. Set Up Database Tables

Run the database setup script:

```bash
php includes/setup.php
```

Or import via MySQL command line:
```bash
mysql -u moviestream_user -p movie_platform < database.sql
```

### 6. Set Directory Permissions

```bash
chmod 755 cache logs assets/images/uploads
chmod 644 includes/config.php
```

For production:
```bash
chmod 600 includes/config.php
```

### 7. Configure Web Server

#### Apache (.htaccess)

Create `.htaccess` in the root directory:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Redirect to HTTPS (recommended for production)
    # RewriteCond %{HTTPS} off
    # RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Remove trailing slashes
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)/$ /$1 [L,R=301]
    
    # Protect sensitive files
    RewriteRule ^includes/ - [F,L]
    RewriteRule ^logs/ - [F,L]
    RewriteRule ^cache/ - [F,L]
    
    # Handle front controller
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . /index.php [L]
</IfModule>

# Security Headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "no-referrer-when-downgrade"
</IfModule>

# Disable directory browsing
Options -Indexes

# PHP Settings
<IfModule mod_php7.c>
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value memory_limit 256M
    php_value max_execution_time 300
</IfModule>
```

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/moviestream;
    index index.php;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Protect sensitive directories
    location ~ ^/(includes|logs|cache)/ {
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

### 8. Default Admin Account

After installation, you can log in with:
- **Username**: `admin`
- **Password**: `admin123`

**⚠️ IMPORTANT**: Change this password immediately after first login!

### 9. Site Configuration

Update the following in `includes/config.php`:

```php
define('SITE_NAME', 'Your Site Name');
define('SITE_URL', 'http://yourdomain.com');
define('SITE_EMAIL', 'admin@yourdomain.com');
```

### 10. PWA Configuration (Optional)

Edit `pwa/manifest.json` to customize:
- App name
- Colors
- Icons (place custom icons in `/assets/icons/`)

### 11. Streaming Servers

The platform comes with 5 pre-configured streaming servers:
1. VidSrc
2. VidSrc Pro
3. Embed.su
4. VidSrc.me
5. 2Embed

You can manage these in the admin panel under Settings → Streaming Servers.

## Post-Installation

### 1. Import Movies from TMDB

1. Log in to the admin panel
2. Navigate to "Import from TMDB"
3. Search for movies or use the discover feature
4. Import movies individually or in bulk

### 2. Configure Cron Jobs (Optional)

For automatic cache cleanup:

```bash
# Add to crontab (crontab -e)
0 2 * * * php /path/to/moviestream/cron/cleanup.php
```

### 3. Enable SSL (Recommended for Production)

Using Let's Encrypt with Certbot:

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com
```

Or for Nginx:

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d yourdomain.com
```

### 4. Production Settings

In `includes/config.php`, set:

```php
define('DEBUG_MODE', false);
```

And configure proper error logging:

```php
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/logs/php-errors.log');
```

## Troubleshooting

### Database Connection Issues
- Verify MySQL is running
- Check database credentials in config.php
- Ensure MySQL user has proper privileges

### API Import Not Working
- Verify TMDB API key is correct
- Check API rate limits
- Review logs in `/logs/api_*.log`

### Permissions Issues
```bash
sudo chown -R www-data:www-data /path/to/moviestream
sudo chmod -R 755 /path/to/moviestream
sudo chmod -R 775 cache logs assets/images/uploads
```

### Cache Issues
Clear cache via admin panel or manually:
```bash
rm -rf cache/*
```

### PWA Not Installing
- Ensure HTTPS is enabled
- Check service worker registration in browser console
- Verify manifest.json is accessible

## Updating

1. Backup your database:
```bash
mysqldump -u moviestream_user -p movie_platform > backup.sql
```

2. Backup config file:
```bash
cp includes/config.php includes/config.backup.php
```

3. Pull/download latest version
4. Restore config file
5. Run any new migrations

## Security Best Practices

1. **Change default admin password immediately**
2. **Use HTTPS in production**
3. **Keep PHP and MySQL updated**
4. **Set proper file permissions**
5. **Use strong database passwords**
6. **Enable firewall rules**
7. **Regular backups**
8. **Monitor error logs**

## Support

For issues and support:
- Check the `/logs/` directory for error logs
- Review the documentation
- Check TMDB API status
- Verify server requirements

## License

This project is provided as-is for educational purposes.
