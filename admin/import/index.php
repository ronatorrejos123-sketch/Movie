<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';
require_once '../../api/tmdb.php';

requireAdmin();

$db = Database::getInstance();
$tmdb = new TMDB();

$results = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'search') {
        $query = sanitize($_POST['query'] ?? '');
        if ($query) {
            try {
                $searchResults = $tmdb->searchMovies($query);
                $results = $searchResults['results'] ?? [];
            } catch (Exception $e) {
                $error = 'Search failed: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'import') {
        $tmdbId = intval($_POST['tmdb_id'] ?? 0);
        if ($tmdbId) {
            try {
                $movieId = $tmdb->importMovie($tmdbId);
                logAdminAction($_SESSION['user_id'], 'imported movie from TMDB', 'movie', $movieId, "TMDB ID: {$tmdbId}");
                redirect('/admin/movies/edit.php?id=' . $movieId . '&success=Movie imported successfully');
            } catch (Exception $e) {
                $error = 'Import failed: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'bulk_import') {
        $tmdbIds = $_POST['tmdb_ids'] ?? [];
        if (!empty($tmdbIds)) {
            $tmdbIds = array_map('intval', $tmdbIds);
            try {
                $importResults = $tmdb->bulkImportMovies($tmdbIds);
                logAdminAction($_SESSION['user_id'], 'bulk imported movies from TMDB', 'movie', null, 
                              "Success: " . count($importResults['success']) . ", Failed: " . count($importResults['failed']));
                redirect('/admin/movies/?success=' . count($importResults['success']) . ' movies imported successfully');
            } catch (Exception $e) {
                $error = 'Bulk import failed: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'discover') {
        $category = sanitize($_POST['category'] ?? 'popular');
        try {
            switch ($category) {
                case 'popular':
                    $discoverResults = $tmdb->getPopularMovies();
                    break;
                case 'trending':
                    $discoverResults = $tmdb->getTrendingMovies();
                    break;
                case 'top_rated':
                    $discoverResults = $tmdb->getTopRatedMovies();
                    break;
                case 'upcoming':
                    $discoverResults = $tmdb->getUpcomingMovies();
                    break;
                default:
                    $discoverResults = $tmdb->getPopularMovies();
            }
            $results = $discoverResults['results'] ?? [];
        } catch (Exception $e) {
            $error = 'Discovery failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Import from TMDB';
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
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="admin-container">
        <?php include '../includes/admin-header.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Import from TMDB</h1>
                <div class="header-actions">
                    <a href="/admin/movies/" class="btn btn-secondary">← Back to Movies</a>
                </div>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <div class="import-options">
                <div class="import-card">
                    <h3>Search Movies</h3>
                    <form method="POST" class="import-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="search">
                        <div class="form-group">
                            <input type="text" 
                                   name="query" 
                                   placeholder="Enter movie title..." 
                                   class="form-control"
                                   required>
                        </div>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>
                </div>
                
                <div class="import-card">
                    <h3>Discover Movies</h3>
                    <form method="POST" class="import-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="discover">
                        <div class="form-group">
                            <select name="category" class="form-control">
                                <option value="popular">Popular</option>
                                <option value="trending">Trending</option>
                                <option value="top_rated">Top Rated</option>
                                <option value="upcoming">Upcoming</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Discover</button>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($results)): ?>
            <div class="import-results">
                <div class="results-header">
                    <h2>Results (<?php echo count($results); ?>)</h2>
                    <button type="button" onclick="bulkImport()" class="btn btn-primary">
                        Import Selected
                    </button>
                </div>
                
                <form method="POST" id="bulkImportForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="bulk_import">
                    
                    <div class="results-grid">
                        <?php foreach ($results as $result): ?>
                        <?php
                        $tmdbId = $result['id'];
                        $existing = $db->selectOne(
                            "SELECT id FROM movies WHERE tmdb_id = :tmdb_id",
                            ['tmdb_id' => $tmdbId]
                        );
                        $isImported = !empty($existing);
                        ?>
                        <div class="result-card <?php echo $isImported ? 'imported' : ''; ?>">
                            <div class="result-poster">
                                <img src="<?php echo getTMDBImageUrl($result['poster_path'], 'w342'); ?>" 
                                     alt="<?php echo htmlspecialchars($result['title']); ?>">
                                <?php if ($isImported): ?>
                                <div class="imported-badge">✓ Imported</div>
                                <?php endif; ?>
                            </div>
                            <div class="result-info">
                                <h4><?php echo htmlspecialchars($result['title']); ?></h4>
                                <div class="result-meta">
                                    <span>⭐ <?php echo $result['vote_average'] ?? 0; ?></span>
                                    <span><?php echo formatDate($result['release_date'] ?? '', 'Y'); ?></span>
                                </div>
                                <p class="result-overview">
                                    <?php echo htmlspecialchars(substr($result['overview'] ?? '', 0, 100)) . '...'; ?>
                                </p>
                                <div class="result-actions">
                                    <?php if (!$isImported): ?>
                                    <label class="checkbox-label">
                                        <input type="checkbox" 
                                               name="tmdb_ids[]" 
                                               value="<?php echo $tmdbId; ?>"
                                               class="import-checkbox">
                                        Select
                                    </label>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="action" value="import">
                                        <input type="hidden" name="tmdb_id" value="<?php echo $tmdbId; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            Import Now
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <a href="/admin/movies/edit.php?id=<?php echo $existing['id']; ?>" 
                                       class="btn btn-sm btn-secondary">
                                        Edit
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script src="/assets/js/admin.js"></script>
    <script>
        function bulkImport() {
            const checked = document.querySelectorAll('.import-checkbox:checked');
            if (checked.length === 0) {
                alert('Please select at least one movie to import');
                return;
            }
            
            if (confirm(`Import ${checked.length} movie(s)?`)) {
                document.getElementById('bulkImportForm').submit();
            }
        }
    </script>
</body>
</html>
