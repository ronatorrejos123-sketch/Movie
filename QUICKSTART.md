# 🚀 MovieStream - Quick Start Guide

Get your movie streaming platform up and running in 10 minutes!

## ⚡ Prerequisites Check

Before starting, ensure you have:
- ✅ PHP 7.4+ installed
- ✅ MySQL 5.7+ installed
- ✅ Apache/Nginx web server
- ✅ cURL, PDO, GD extensions enabled

## 📦 Installation Steps

### Step 1: Database Setup (2 minutes)

```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE movie_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Create user (optional but recommended)
CREATE USER 'moviestream'@'localhost' IDENTIFIED BY 'your_strong_password';
GRANT ALL PRIVILEGES ON movie_platform.* TO 'moviestream'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 2: Configure Database (1 minute)

Edit `includes/config.php`:

```php
// Update these lines (around line 16-19)
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_platform');
define('DB_USER', 'moviestream');  // or 'root'
define('DB_PASS', 'your_strong_password');
```

### Step 3: Run Database Setup (1 minute)

```bash
cd /path/to/moviestream
php includes/setup.php
```

You should see:
```
Users table created.
Movies table created.
Streaming servers table created.
...
Default admin user created (username: admin, password: admin123)
Database setup completed successfully!
```

### Step 4: Get API Keys (5 minutes)

#### TMDB API Key (REQUIRED)
1. Go to https://www.themoviedb.org/signup
2. Verify your email
3. Go to Settings → API → Request API Key
4. Choose "Developer" option
5. Fill in the form (use any URL for development)
6. Copy your API key

Add to `includes/config.php` (line 33):
```php
define('TMDB_API_KEY', 'your_tmdb_api_key_here');
```

#### YouTube API Key (OPTIONAL)
1. Go to https://console.cloud.google.com/
2. Create a new project
3. Enable "YouTube Data API v3"
4. Create Credentials → API Key
5. Copy your API key

Add to `includes/config.php` (line 40):
```php
define('YOUTUBE_API_KEY', 'your_youtube_api_key_here');
```

### Step 5: Set Permissions (1 minute)

```bash
chmod 755 cache logs assets/images/uploads
chmod 644 includes/config.php

# For production:
chmod 600 includes/config.php
```

### Step 6: Access Your Site

**Frontend**: http://localhost/moviestream/ (or your domain)  
**Admin Panel**: http://localhost/moviestream/admin/

**Default Admin Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **IMPORTANT:** Change this password immediately after first login!

## 🎬 Import Your First Movies

### Method 1: Quick Import (Recommended for Testing)

1. Login to admin panel
2. Click "Import from TMDB"
3. Click "Discover" → Select "Popular"
4. Check some movies
5. Click "Import Selected"

### Method 2: Search and Import

1. Go to "Import from TMDB"
2. Enter a movie title (e.g., "The Matrix")
3. Click "Search"
4. Click "Import Now" on desired movie
5. Wait for import to complete

## ✅ Verification Checklist

After installation, verify:

- [ ] Can access homepage (shows "No movies found" initially)
- [ ] Can login to admin panel with default credentials
- [ ] Can search for movies in TMDB import
- [ ] Can import a movie successfully
- [ ] Can view the imported movie on frontend
- [ ] Can play the movie (streaming servers work)
- [ ] Can change admin password

## 🔧 Common Issues & Solutions

### "Database connection failed"
- ✅ Check MySQL is running: `sudo service mysql status`
- ✅ Verify credentials in `includes/config.php`
- ✅ Check user has proper permissions

### "TMDB API key is not configured"
- ✅ Make sure you added the API key to config.php
- ✅ Check there are no extra spaces or quotes
- ✅ Verify the key is valid at TMDB website

### "Permission denied" errors
- ✅ Run: `chmod 755 cache logs assets/images/uploads`
- ✅ Check web server user owns the files
- ✅ On Linux: `sudo chown -R www-data:www-data /path/to/moviestream`

### Movies not playing
- ✅ Check if TMDB ID is set for the movie
- ✅ Verify streaming servers are enabled in admin
- ✅ Try different streaming servers
- ✅ Check browser console for errors

### Admin panel styling broken
- ✅ Check if `assets/css/admin.css` exists
- ✅ Verify file permissions
- ✅ Clear browser cache (Ctrl+Shift+R)

## 🎨 Customization Quick Tips

### Change Site Name
Edit `includes/config.php` (line 25):
```php
define('SITE_NAME', 'Your Cool Movie Site');
```

### Change Theme Colors
Edit `assets/css/style.css` (lines 9-11):
```css
--primary-color: #e50914;  /* Main brand color */
--secondary-color: #0f3460; /* Secondary color */
--dark-bg: #0a0a0a;        /* Background */
```

### Add Custom Logo
1. Create/find your logo image (200x50px recommended)
2. Save as `assets/images/logo.png`
3. Update header.php to use it

### Change Default Server
Edit `includes/config.php` - reorder STREAMING_SERVERS array  
The first server is used as default

## 📱 Enable PWA

The PWA is already configured! To test:

1. On mobile Chrome: Menu → "Add to Home screen"
2. On desktop Chrome: Address bar → Install icon
3. On Safari (iOS): Share → "Add to Home Screen"

## 🚀 Production Deployment

Before going live:

1. **Disable Debug Mode**
   ```php
   // includes/config.php
   define('DEBUG_MODE', false);
   ```

2. **Enable HTTPS**
   ```bash
   # Using Let's Encrypt
   sudo certbot --apache -d yourdomain.com
   ```

3. **Update Site URL**
   ```php
   // includes/config.php
   define('SITE_URL', 'https://yourdomain.com');
   ```

4. **Secure Config File**
   ```bash
   chmod 600 includes/config.php
   ```

5. **Change Admin Password**
   - Login to admin panel
   - Go to Settings/Profile
   - Change password

6. **Enable .htaccess Security**
   Uncomment HTTPS redirect in `.htaccess`

## 📚 Next Steps

- [ ] Import 20-50 movies for testing
- [ ] Customize colors and branding
- [ ] Test on different devices
- [ ] Configure streaming servers
- [ ] Set up automatic backups
- [ ] Add custom error pages
- [ ] Configure email notifications (future)

## 🆘 Need Help?

- 📖 Read full documentation: [INSTALLATION.md](INSTALLATION.md)
- 🐛 Check error logs: `logs/error_*.log`
- 🔍 Search issues on GitHub
- 💬 Community support forum

## 🎉 You're Ready!

Your movie streaming platform is now ready to use!

**Happy Streaming! 🍿🎬**

---

*For advanced configuration and features, see the full documentation.*
