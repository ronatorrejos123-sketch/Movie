<?php
/**
 * Configuration File
 * Central configuration for the Movie Streaming Platform
 */

// Error Reporting - Set to E_ALL for development, 0 for production
define('DEBUG_MODE', true);
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_platform');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_NAME', 'MovieStream');
define('SITE_URL', 'http://localhost');
define('ADMIN_URL', SITE_URL . '/admin');
define('SITE_EMAIL', 'admin@moviestream.com');
define('ITEMS_PER_PAGE', 20);

// Directory Paths
define('BASE_PATH', dirname(__DIR__));
define('CACHE_PATH', BASE_PATH . '/cache');
define('LOG_PATH', BASE_PATH . '/logs');
define('UPLOAD_PATH', BASE_PATH . '/assets/images/uploads');

// TMDB API Configuration
define('TMDB_API_KEY', ''); // Add your TMDB API key here
define('TMDB_API_URL', 'https://api.themoviedb.org/3');
define('TMDB_IMAGE_BASE', 'https://image.tmdb.org/t/p');
define('TMDB_POSTER_SIZE', 'w500');
define('TMDB_BACKDROP_SIZE', 'original');
define('TMDB_CACHE_DURATION', 86400); // 24 hours

// YouTube API Configuration
define('YOUTUBE_API_KEY', ''); // Add your YouTube API key here
define('YOUTUBE_API_URL', 'https://www.googleapis.com/youtube/v3');
define('YOUTUBE_CACHE_DURATION', 3600); // 1 hour

// Streaming Servers Configuration
define('STREAMING_SERVERS', [
    'vidsrc' => [
        'name' => 'VidSrc',
        'url' => 'https://vidsrc.to/embed/movie/{tmdb_id}',
        'priority' => 1,
        'enabled' => true
    ],
    'vidsrc_pro' => [
        'name' => 'VidSrc Pro',
        'url' => 'https://vidsrc.pro/embed/movie/{tmdb_id}',
        'priority' => 2,
        'enabled' => true
    ],
    'embed_su' => [
        'name' => 'Embed.su',
        'url' => 'https://embed.su/embed/movie/{tmdb_id}',
        'priority' => 3,
        'enabled' => true
    ],
    'vidsrc_me' => [
        'name' => 'VidSrc.me',
        'url' => 'https://vidsrc.me/embed/movie?tmdb={tmdb_id}',
        'priority' => 4,
        'enabled' => true
    ],
    'two_embed' => [
        'name' => '2Embed',
        'url' => 'https://www.2embed.to/embed/tmdb/movie?id={tmdb_id}',
        'priority' => 5,
        'enabled' => true
    ]
]);

// Session Configuration
define('SESSION_LIFETIME', 3600 * 24); // 24 hours
define('SESSION_NAME', 'MOVIESTREAM_SESSION');
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
ini_set('session.use_strict_mode', 1);

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LIFETIME', 3600);
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Cache Configuration
define('ENABLE_CACHE', true);
define('CACHE_DEFAULT_TTL', 3600);

// Video Player Configuration
define('ENABLE_PLYR', true);
define('ENABLE_YOUTUBE_PLAYER', true);
define('ENABLE_SHAKA_PLAYER', true);

// DRM Configuration (optional)
define('DRM_ENABLED', false);
define('DRM_LICENSE_URL', '');

// Rate Limiting
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_PERIOD', 3600); // 1 hour

// PWA Configuration
define('PWA_ENABLED', true);
define('PWA_NAME', 'MovieStream');
define('PWA_SHORT_NAME', 'MovieStream');
define('PWA_THEME_COLOR', '#1a1a2e');
define('PWA_BACKGROUND_COLOR', '#0f3460');

// Logging
define('LOG_ERRORS', true);
define('LOG_API_CALLS', true);
define('LOG_ADMIN_ACTIONS', true);

// Timezone
date_default_timezone_set('UTC');
