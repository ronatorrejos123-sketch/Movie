<?php
/**
 * Database Setup Script
 * Creates all necessary tables with optimized indexes
 */

require_once 'config.php';
require_once 'database.php';

class DatabaseSetup {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function setup() {
        try {
            $this->createUsersTable();
            $this->createMoviesTable();
            $this->createStreamingServersTable();
            $this->createApiCacheTable();
            $this->createAdminLogsTable();
            $this->createUserPreferencesTable();
            $this->createViewingHistoryTable();
            $this->createRateLimitTable();
            $this->createSessionsTable();
            $this->insertDefaultData();
            
            echo "Database setup completed successfully!\n";
            return true;
        } catch (Exception $e) {
            echo "Setup failed: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    private function createUsersTable() {
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user',
            status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL,
            login_attempts INT DEFAULT 0,
            locked_until TIMESTAMP NULL,
            INDEX idx_username (username),
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Users table created.\n";
    }
    
    private function createMoviesTable() {
        $sql = "CREATE TABLE IF NOT EXISTS movies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tmdb_id INT UNIQUE,
            title VARCHAR(255) NOT NULL,
            original_title VARCHAR(255),
            slug VARCHAR(255) UNIQUE,
            overview TEXT,
            poster_path VARCHAR(255),
            backdrop_path VARCHAR(255),
            release_date DATE,
            runtime INT,
            rating DECIMAL(3,1) DEFAULT 0.0,
            vote_count INT DEFAULT 0,
            popularity DECIMAL(10,3) DEFAULT 0.0,
            genres JSON,
            cast JSON,
            directors JSON,
            youtube_id VARCHAR(50),
            video_url VARCHAR(500),
            video_type ENUM('mp4', 'webm', 'mpd', 'youtube', 'embed') DEFAULT 'embed',
            status ENUM('active', 'inactive', 'processing') DEFAULT 'active',
            views INT DEFAULT 0,
            featured BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tmdb_id (tmdb_id),
            INDEX idx_slug (slug),
            INDEX idx_release_date (release_date),
            INDEX idx_rating (rating),
            INDEX idx_popularity (popularity),
            INDEX idx_status (status),
            INDEX idx_featured (featured),
            INDEX idx_views (views),
            FULLTEXT idx_title (title, original_title),
            FULLTEXT idx_overview (overview)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Movies table created.\n";
    }
    
    private function createStreamingServersTable() {
        $sql = "CREATE TABLE IF NOT EXISTS streaming_servers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(50) UNIQUE NOT NULL,
            url_pattern VARCHAR(500) NOT NULL,
            priority INT DEFAULT 0,
            enabled BOOLEAN DEFAULT TRUE,
            status ENUM('online', 'offline', 'checking') DEFAULT 'online',
            last_check TIMESTAMP NULL,
            success_rate DECIMAL(5,2) DEFAULT 100.0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_priority (priority),
            INDEX idx_enabled (enabled),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Streaming servers table created.\n";
    }
    
    private function createApiCacheTable() {
        $sql = "CREATE TABLE IF NOT EXISTS api_cache (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cache_key VARCHAR(255) UNIQUE NOT NULL,
            cache_data LONGTEXT NOT NULL,
            cache_type ENUM('tmdb', 'youtube', 'other') DEFAULT 'other',
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cache_key (cache_key),
            INDEX idx_expires_at (expires_at),
            INDEX idx_cache_type (cache_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "API cache table created.\n";
    }
    
    private function createAdminLogsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(50),
            entity_id INT,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_entity (entity_type, entity_id),
            INDEX idx_created_at (created_at),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Admin logs table created.\n";
    }
    
    private function createUserPreferencesTable() {
        $sql = "CREATE TABLE IF NOT EXISTS user_preferences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            preferred_server VARCHAR(50),
            preferred_quality VARCHAR(20),
            autoplay BOOLEAN DEFAULT TRUE,
            subtitles BOOLEAN DEFAULT FALSE,
            theme ENUM('light', 'dark', 'auto') DEFAULT 'dark',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user (user_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "User preferences table created.\n";
    }
    
    private function createViewingHistoryTable() {
        $sql = "CREATE TABLE IF NOT EXISTS viewing_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            movie_id INT NOT NULL,
            progress INT DEFAULT 0,
            completed BOOLEAN DEFAULT FALSE,
            last_watched TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_movie (user_id, movie_id),
            INDEX idx_last_watched (last_watched),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Viewing history table created.\n";
    }
    
    private function createRateLimitTable() {
        $sql = "CREATE TABLE IF NOT EXISTS rate_limit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            endpoint VARCHAR(100) NOT NULL,
            request_count INT DEFAULT 1,
            window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ip_endpoint (ip_address, endpoint),
            INDEX idx_window_start (window_start)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Rate limit table created.\n";
    }
    
    private function createSessionsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS sessions (
            id VARCHAR(128) PRIMARY KEY,
            user_id INT,
            data TEXT,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            user_agent VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_last_activity (last_activity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        echo "Sessions table created.\n";
    }
    
    private function insertDefaultData() {
        $defaultAdmin = [
            'username' => 'admin',
            'email' => 'admin@moviestream.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active'
        ];
        
        try {
            $this->db->insert('users', $defaultAdmin);
            echo "Default admin user created (username: admin, password: admin123)\n";
        } catch (Exception $e) {
            echo "Admin user may already exist.\n";
        }
        
        foreach (STREAMING_SERVERS as $slug => $server) {
            try {
                $this->db->insert('streaming_servers', [
                    'name' => $server['name'],
                    'slug' => $slug,
                    'url_pattern' => $server['url'],
                    'priority' => $server['priority'],
                    'enabled' => $server['enabled'] ? 1 : 0
                ]);
            } catch (Exception $e) {
                echo "Server {$server['name']} may already exist.\n";
            }
        }
        
        echo "Default streaming servers inserted.\n";
    }
}

if (php_sapi_name() === 'cli') {
    $setup = new DatabaseSetup();
    $setup->setup();
}
