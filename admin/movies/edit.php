<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

requireAdmin();

$db = Database::getInstance();
$movieId = isset($_GET['id']) ? intval($_GET['id']) : 0;

$movie = null;
$isEdit = false;

if ($movieId) {
    $movie = $db->selectOne("SELECT * FROM movies WHERE id = :id", ['id' => $movieId]);
    if (!$movie) {
        redirect('/admin/movies/');
    }
    $isEdit = true;
}

$error = '';
$success = isset($_GET['success']) ? $_GET['success'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $data = [
            'title' => sanitize($_POST['title'] ?? ''),
            'original_title' => sanitize($_POST['original_title'] ?? ''),
            'slug' => generateSlug($_POST['title'] ?? ''),
            'overview' => sanitize($_POST['overview'] ?? ''),
            'release_date' => sanitize($_POST['release_date'] ?? ''),
            'runtime' => intval($_POST['runtime'] ?? 0),
            'rating' => floatval($_POST['rating'] ?? 0),
            'video_url' => sanitize($_POST['video_url'] ?? ''),
            'video_type' => sanitize($_POST['video_type'] ?? 'embed'),
            'youtube_id' => sanitize($_POST['youtube_id'] ?? ''),
            'status' => sanitize($_POST['status'] ?? 'active'),
            'featured' => isset($_POST['featured']) ? 1 : 0
        ];
        
        if (empty($data['title'])) {
            $error = 'Title is required';
        } else {
            try {
                if ($isEdit) {
                    $db->update('movies', $data, 'id = :id', ['id' => $movieId]);
                    logAdminAction($_SESSION['user_id'], 'updated movie', 'movie', $movieId);
                    $success = 'Movie updated successfully';
                } else {
                    $movieId = $db->insert('movies', $data);
                    logAdminAction($_SESSION['user_id'], 'created movie', 'movie', $movieId);
                    redirect('/admin/movies/edit.php?id=' . $movieId . '&success=Movie created successfully');
                }
                
                $movie = $db->selectOne("SELECT * FROM movies WHERE id = :id", ['id' => $movieId]);
            } catch (Exception $e) {
                $error = 'Failed to save movie: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Movie' : 'Add Movie';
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
                <h1><?php echo $pageTitle; ?></h1>
                <div class="header-actions">
                    <a href="/admin/movies/" class="btn btn-secondary">← Back to Movies</a>
                    <?php if ($isEdit): ?>
                    <a href="/watch.php?id=<?php echo $movieId; ?>" class="btn btn-secondary" target="_blank">👁 View</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-grid">
                        <div class="form-section">
                            <h3>Basic Information</h3>
                            
                            <div class="form-group">
                                <label for="title">Title *</label>
                                <input type="text" 
                                       id="title" 
                                       name="title" 
                                       class="form-control" 
                                       value="<?php echo $movie ? htmlspecialchars($movie['title']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="original_title">Original Title</label>
                                <input type="text" 
                                       id="original_title" 
                                       name="original_title" 
                                       class="form-control" 
                                       value="<?php echo $movie ? htmlspecialchars($movie['original_title']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="overview">Overview</label>
                                <textarea id="overview" 
                                          name="overview" 
                                          class="form-control" 
                                          rows="6"><?php echo $movie ? htmlspecialchars($movie['overview']) : ''; ?></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="release_date">Release Date</label>
                                    <input type="date" 
                                           id="release_date" 
                                           name="release_date" 
                                           class="form-control" 
                                           value="<?php echo $movie ? $movie['release_date'] : ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="runtime">Runtime (minutes)</label>
                                    <input type="number" 
                                           id="runtime" 
                                           name="runtime" 
                                           class="form-control" 
                                           value="<?php echo $movie ? $movie['runtime'] : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="rating">Rating (0-10)</label>
                                    <input type="number" 
                                           id="rating" 
                                           name="rating" 
                                           class="form-control" 
                                           step="0.1" 
                                           min="0" 
                                           max="10" 
                                           value="<?php echo $movie ? $movie['rating'] : ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="active" <?php echo ($movie && $movie['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($movie && $movie['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                        <option value="processing" <?php echo ($movie && $movie['status'] === 'processing') ? 'selected' : ''; ?>>Processing</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" 
                                           name="featured" 
                                           <?php echo ($movie && $movie['featured']) ? 'checked' : ''; ?>>
                                    Featured Movie
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Video Sources</h3>
                            
                            <div class="form-group">
                                <label for="youtube_id">YouTube Video ID</label>
                                <input type="text" 
                                       id="youtube_id" 
                                       name="youtube_id" 
                                       class="form-control" 
                                       value="<?php echo $movie ? htmlspecialchars($movie['youtube_id']) : ''; ?>"
                                       placeholder="dQw4w9WgXcQ">
                                <small>For trailers or full movies on YouTube</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="video_url">Direct Video URL (Optional)</label>
                                <input type="url" 
                                       id="video_url" 
                                       name="video_url" 
                                       class="form-control" 
                                       value="<?php echo $movie ? htmlspecialchars($movie['video_url']) : ''; ?>"
                                       placeholder="https://example.com/video.mp4">
                            </div>
                            
                            <div class="form-group">
                                <label for="video_type">Video Type</label>
                                <select id="video_type" name="video_type" class="form-control">
                                    <option value="embed" <?php echo ($movie && $movie['video_type'] === 'embed') ? 'selected' : ''; ?>>Embed (Use streaming servers)</option>
                                    <option value="mp4" <?php echo ($movie && $movie['video_type'] === 'mp4') ? 'selected' : ''; ?>>MP4</option>
                                    <option value="webm" <?php echo ($movie && $movie['video_type'] === 'webm') ? 'selected' : ''; ?>>WebM</option>
                                    <option value="mpd" <?php echo ($movie && $movie['video_type'] === 'mpd') ? 'selected' : ''; ?>>MPD (DASH)</option>
                                    <option value="youtube" <?php echo ($movie && $movie['video_type'] === 'youtube') ? 'selected' : ''; ?>>YouTube</option>
                                </select>
                            </div>
                            
                            <?php if ($movie && $movie['tmdb_id']): ?>
                            <div class="info-box">
                                <strong>TMDB ID:</strong> <?php echo $movie['tmdb_id']; ?><br>
                                <strong>Slug:</strong> <?php echo htmlspecialchars($movie['slug']); ?><br>
                                <strong>Views:</strong> <?php echo formatNumber($movie['views']); ?><br>
                                <strong>Created:</strong> <?php echo formatDate($movie['created_at'], 'M d, Y H:i'); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-large">
                            <?php echo $isEdit ? 'Update Movie' : 'Create Movie'; ?>
                        </button>
                        <a href="/admin/movies/" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script src="/assets/js/admin.js"></script>
</body>
</html>
