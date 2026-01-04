# MovieStream - Complete Movie Streaming Platform

A production-ready movie streaming web application built with pure PHP, MySQL, and modern web technologies including PWA capabilities.

![License](https://img.shields.io/badge/license-MIT-blue.svg)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange)

## 🎬 Features

### Frontend Features
- **Responsive Design**: Mobile-first approach with CSS Grid and Flexbox
- **Multi-Player Support**: 
  - Plyr.io for MP4/WebM files
  - YouTube embedded player
  - Shaka Player for MPD files with DRM support
- **Multi-Server Streaming**: 5+ streaming servers with automatic failover
- **PWA Support**: Full Progressive Web App implementation
- **Smart Search**: Advanced search with filters and sorting
- **Hero Slider**: Featured movies carousel
- **Movie Details**: Complete information with cast, ratings, and trailers

### Admin Panel Features
- **Dashboard**: Statistics and analytics overview
- **CRUD Operations**: Complete movie management
- **TMDB Integration**: 
  - Auto-import movie metadata
  - Search and discover movies
  - Bulk import functionality
- **YouTube Integration**: Trailer search and embedding
- **Server Management**: Configure streaming servers
- **User Management**: Admin and user accounts
- **Activity Logs**: Track all admin actions
- **Cache Management**: Built-in caching system

### Technical Features
- **Security**: 
  - SQL injection prevention
  - XSS protection
  - CSRF tokens
  - Password hashing
  - Session management
- **Performance**:
  - Database query optimization
  - API response caching
  - Lazy loading images
  - Service worker caching
- **APIs**:
  - TMDB API integration
  - YouTube Data API v3
  - RESTful architecture

## 📋 Requirements

- PHP 7.4 or higher (8.0+ recommended)
- MySQL 5.7+ / MariaDB 10.3+
- Apache/Nginx with mod_rewrite
- cURL extension
- PDO extension
- JSON extension
- GD extension

## 🚀 Quick Start

### 1. Clone Repository

```bash
git clone https://github.com/yourusername/moviestream.git
cd moviestream
```

### 2. Database Setup

```bash
# Create database
mysql -u root -p
CREATE DATABASE movie_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
# Run setup script
php includes/setup.php
```

### 3. Configure

Edit `includes/config.php`:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_platform');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');

// API Keys
define('TMDB_API_KEY', 'your_tmdb_api_key');
define('YOUTUBE_API_KEY', 'your_youtube_api_key');

// Site Settings
define('SITE_NAME', 'MovieStream');
define('SITE_URL', 'http://yourdomain.com');
```

### 4. Set Permissions

```bash
chmod 755 cache logs assets/images/uploads
chmod 600 includes/config.php
```

### 5. Access Admin Panel

- URL: `http://yourdomain.com/admin/`
- Username: `admin`
- Password: `admin123`

**⚠️ Change the default password immediately!**

## 📁 Project Structure

```
moviestream/
├── admin/              # Admin panel
│   ├── includes/       # Admin components
│   ├── movies/         # Movie management
│   └── import/         # TMDB import
├── api/                # API integrations
│   ├── tmdb.php        # TMDB API class
│   └── youtube.php     # YouTube API class
├── assets/             # Static assets
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript files
│   ├── images/         # Images
│   └── icons/          # PWA icons
├── includes/           # Core files
│   ├── config.php      # Configuration
│   ├── database.php    # Database class
│   ├── functions.php   # Helper functions
│   └── setup.php       # Database setup
├── player/             # Video player components
├── pwa/                # PWA files
│   ├── manifest.json   # App manifest
│   └── service-worker.js
├── cache/              # API cache
├── logs/               # Error logs
├── index.php           # Homepage
├── watch.php           # Player page
├── movie.php           # Movie details
└── login.php           # Authentication
```

## 🔧 Configuration

### API Keys

#### TMDB API
1. Sign up at https://www.themoviedb.org/
2. Request API key from Settings → API
3. Add to `includes/config.php`

#### YouTube API
1. Create project at https://console.cloud.google.com/
2. Enable YouTube Data API v3
3. Create API credentials
4. Add to `includes/config.php`

### Streaming Servers

Configure in `includes/config.php`:

```php
define('STREAMING_SERVERS', [
    'vidsrc' => [
        'name' => 'VidSrc',
        'url' => 'https://vidsrc.to/embed/movie/{tmdb_id}',
        'priority' => 1,
        'enabled' => true
    ],
    // Add more servers...
]);
```

### Security Settings

```php
// Session
define('SESSION_LIFETIME', 3600 * 24);

// Rate Limiting
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_PERIOD', 3600);

// Password
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
```

## 🎨 Customization

### Theme Colors

Edit `includes/config.php`:

```php
define('PWA_THEME_COLOR', '#1a1a2e');
define('PWA_BACKGROUND_COLOR', '#0f3460');
```

Or modify CSS variables in `assets/css/style.css`:

```css
:root {
    --primary-color: #e50914;
    --secondary-color: #0f3460;
    --dark-bg: #0a0a0a;
}
```

### Logo and Branding

Replace files in `/assets/icons/` with your own:
- icon-192x192.png
- icon-512x512.png
- favicon.ico

## 📱 PWA Installation

The app can be installed on:
- Android devices (Chrome, Firefox)
- iOS devices (Safari - Add to Home Screen)
- Desktop (Chrome, Edge)

Features:
- Offline functionality
- Home screen icon
- Full-screen mode
- Push notifications (optional)

## 🔐 Security

### Best Practices
- Change default admin credentials
- Use HTTPS in production
- Keep PHP and MySQL updated
- Set proper file permissions
- Use strong database passwords
- Enable firewall rules
- Regular backups

### File Permissions
```bash
# Directories
chmod 755 cache logs uploads

# Config files
chmod 600 includes/config.php

# Public files
chmod 644 *.php
```

## 📊 Performance

### Caching
- API responses cached for 24 hours
- Service worker caches static assets
- Database query optimization
- Lazy loading images

### Optimization
```php
// Enable production mode
define('DEBUG_MODE', false);

// Cache configuration
define('ENABLE_CACHE', true);
define('CACHE_DEFAULT_TTL', 3600);
```

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Check MySQL is running
- Verify credentials in config.php
- Check user privileges

**API Import Not Working**
- Verify API keys are correct
- Check API rate limits
- Review logs in `/logs/api_*.log`

**Permissions Error**
```bash
sudo chown -R www-data:www-data /path/to/moviestream
sudo chmod -R 755 /path/to/moviestream
```

**Cache Issues**
- Clear via admin panel
- Or manually: `rm -rf cache/*`

### Debug Mode

Enable in `includes/config.php`:

```php
define('DEBUG_MODE', true);
```

## 📚 Documentation

- [Installation Guide](INSTALLATION.md)
- [API Documentation](docs/API.md)
- [Developer Guide](docs/DEVELOPER.md)
- [Security Guide](docs/SECURITY.md)

## 🤝 Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🙏 Acknowledgments

- [TMDB](https://www.themoviedb.org/) - Movie database and API
- [Plyr.io](https://plyr.io/) - HTML5 video player
- [Shaka Player](https://github.com/shaka-project/shaka-player) - DASH player
- [YouTube API](https://developers.google.com/youtube) - Video integration

## 📞 Support

For support and questions:
- Create an issue on GitHub
- Check the documentation
- Review error logs

## ⚖️ Legal Notice

This platform is for educational purposes. Ensure you have proper rights and licenses for any content you stream. The developers are not responsible for any misuse of this software.

## 🚧 Roadmap

- [ ] Advanced search filters
- [ ] User ratings and reviews
- [ ] Watchlist functionality
- [ ] Email notifications
- [ ] Multi-language support
- [ ] TV series support
- [ ] Advanced analytics
- [ ] Social features

---

**Made with ❤️ for movie enthusiasts**
