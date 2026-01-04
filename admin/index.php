<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

requireAdmin();

$db = Database::getInstance();

$stats = [
    'total_movies' => $db->selectOne("SELECT COUNT(*) as count FROM movies")['count'],
    'active_movies' => $db->selectOne("SELECT COUNT(*) as count FROM movies WHERE status = 'active'")['count'],
    'total_views' => $db->selectOne("SELECT SUM(views) as total FROM movies")['total'] ?? 0,
    'total_users' => $db->selectOne("SELECT COUNT(*) as count FROM users")['count']
];

$recentMovies = $db->select(
    "SELECT * FROM movies ORDER BY created_at DESC LIMIT 10"
);

$recentLogs = $db->select(
    "SELECT al.*, u.username 
     FROM admin_logs al 
     JOIN users u ON al.user_id = u.id 
     ORDER BY al.created_at DESC 
     LIMIT 15"
);

$popularMovies = $db->select(
    "SELECT * FROM movies ORDER BY views DESC LIMIT 10"
);

$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Panel</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-body">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Dashboard</h1>
                <div class="header-actions">
                    <a href="/admin/movies/add.php" class="btn btn-primary">+ Add Movie</a>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">🎬</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo formatNumber($stats['total_movies']); ?></div>
                        <div class="stat-label">Total Movies</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✓</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo formatNumber($stats['active_movies']); ?></div>
                        <div class="stat-label">Active Movies</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👁</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo formatNumber($stats['total_views']); ?></div>
                        <div class="stat-label">Total Views</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo formatNumber($stats['total_users']); ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Recent Movies</h2>
                        <a href="/admin/movies/" class="view-all">View All →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Rating</th>
                                    <th>Views</th>
                                    <th>Status</th>
                                    <th>Added</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentMovies as $movie): ?>
                                <tr>
                                    <td>#<?php echo $movie['id']; ?></td>
                                    <td>
                                        <div class="movie-cell">
                                            <img src="<?php echo getTMDBImageUrl($movie['poster_path'], 'w92'); ?>" 
                                                 alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                                 class="cell-poster">
                                            <span><?php echo htmlspecialchars($movie['title']); ?></span>
                                        </div>
                                    </td>
                                    <td>⭐ <?php echo $movie['rating']; ?></td>
                                    <td><?php echo formatNumber($movie['views']); ?></td>
                                    <td><span class="status-badge status-<?php echo $movie['status']; ?>"><?php echo $movie['status']; ?></span></td>
                                    <td><?php echo timeAgo($movie['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Popular Movies</h2>
                        <a href="/admin/movies/?sort=views" class="view-all">View All →</a>
                    </div>
                    <div class="popular-list">
                        <?php foreach ($popularMovies as $index => $movie): ?>
                        <div class="popular-item">
                            <div class="rank">#<?php echo $index + 1; ?></div>
                            <img src="<?php echo getTMDBImageUrl($movie['poster_path'], 'w92'); ?>" 
                                 alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                 class="popular-poster">
                            <div class="popular-info">
                                <div class="popular-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                <div class="popular-views">👁 <?php echo formatNumber($movie['views']); ?> views</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>Recent Activity</h2>
                    <a href="/admin/logs/" class="view-all">View All →</a>
                </div>
                <div class="activity-list">
                    <?php foreach ($recentLogs as $log): ?>
                    <div class="activity-item">
                        <div class="activity-icon">📝</div>
                        <div class="activity-content">
                            <div class="activity-text">
                                <strong><?php echo htmlspecialchars($log['username']); ?></strong>
                                <?php echo htmlspecialchars($log['action']); ?>
                                <?php if ($log['entity_type']): ?>
                                <span class="entity-type"><?php echo htmlspecialchars($log['entity_type']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="activity-time"><?php echo timeAgo($log['created_at']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script src="/assets/js/admin.js"></script>
</body>
</html>
