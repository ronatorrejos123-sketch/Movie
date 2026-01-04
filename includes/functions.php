<?php
/**
 * Common Functions and Utilities
 * Helper functions used throughout the application
 */

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    if (empty($text)) {
        return 'n-a';
    }
    
    return $text;
}

function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        $_SESSION[CSRF_TOKEN_NAME . '_time'] = time();
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCSRFToken($token) {
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || !isset($_SESSION[CSRF_TOKEN_NAME . '_time'])) {
        return false;
    }
    
    $tokenAge = time() - $_SESSION[CSRF_TOKEN_NAME . '_time'];
    if ($tokenAge > CSRF_TOKEN_LIFETIME) {
        unset($_SESSION[CSRF_TOKEN_NAME]);
        unset($_SESSION[CSRF_TOKEN_NAME . '_time']);
        return false;
    }
    
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /');
        exit;
    }
}

function redirect($url) {
    header("Location: {$url}");
    exit;
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function logError($message, $file = 'error') {
    if (LOG_ERRORS) {
        $logFile = LOG_PATH . "/{$file}_" . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}

function logApiCall($api, $endpoint, $params = []) {
    if (LOG_API_CALLS) {
        $logFile = LOG_PATH . "/api_" . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$api} - {$endpoint} - " . json_encode($params) . "\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}

function logAdminAction($userId, $action, $entityType = null, $entityId = null, $details = null) {
    if (LOG_ADMIN_ACTIONS) {
        try {
            $db = Database::getInstance();
            $db->insert('admin_logs', [
                'user_id' => $userId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => $details,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) {
            logError("Failed to log admin action: " . $e->getMessage());
        }
    }
}

function checkRateLimit($identifier, $maxRequests = null, $period = null) {
    if (!RATE_LIMIT_ENABLED) {
        return true;
    }
    
    $maxRequests = $maxRequests ?? RATE_LIMIT_REQUESTS;
    $period = $period ?? RATE_LIMIT_PERIOD;
    
    $db = Database::getInstance();
    $endpoint = $_SERVER['REQUEST_URI'] ?? '/';
    
    $sql = "SELECT request_count, window_start FROM rate_limit 
            WHERE ip_address = :ip AND endpoint = :endpoint 
            AND window_start > DATE_SUB(NOW(), INTERVAL :period SECOND)";
    
    $result = $db->selectOne($sql, [
        'ip' => $identifier,
        'endpoint' => $endpoint,
        'period' => $period
    ]);
    
    if ($result) {
        if ($result['request_count'] >= $maxRequests) {
            return false;
        }
        
        $db->query("UPDATE rate_limit SET request_count = request_count + 1 
                    WHERE ip_address = :ip AND endpoint = :endpoint",
            ['ip' => $identifier, 'endpoint' => $endpoint]
        );
    } else {
        $db->insert('rate_limit', [
            'ip_address' => $identifier,
            'endpoint' => $endpoint,
            'request_count' => 1
        ]);
    }
    
    return true;
}

function formatRuntime($minutes) {
    if (!$minutes) return 'N/A';
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    return $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
}

function formatDate($date, $format = 'M d, Y') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

function formatNumber($number) {
    if ($number >= 1000000) {
        return round($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return round($number / 1000, 1) . 'K';
    }
    return $number;
}

function getTMDBImageUrl($path, $size = 'original') {
    if (!$path) return '/assets/images/no-poster.jpg';
    return TMDB_IMAGE_BASE . "/{$size}{$path}";
}

function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', $time);
}

function cleanCache($type = null) {
    $db = Database::getInstance();
    
    if ($type) {
        $db->delete('api_cache', 'cache_type = :type OR expires_at < NOW()', ['type' => $type]);
    } else {
        $db->delete('api_cache', 'expires_at < NOW()');
    }
}

function getClientIP() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

function pagination($currentPage, $totalItems, $perPage = null) {
    $perPage = $perPage ?? ITEMS_PER_PAGE;
    $totalPages = ceil($totalItems / $perPage);
    
    return [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'total_items' => $totalItems,
        'per_page' => $perPage,
        'offset' => ($currentPage - 1) * $perPage,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword($password) {
    return strlen($password) >= PASSWORD_MIN_LENGTH;
}

function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function compressImage($source, $destination, $quality = 80) {
    $info = getimagesize($source);
    
    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($source);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
    } elseif ($info['mime'] == 'image/gif') {
        $image = imagecreatefromgif($source);
    } else {
        return false;
    }
    
    imagejpeg($image, $destination, $quality);
    imagedestroy($image);
    
    return true;
}
