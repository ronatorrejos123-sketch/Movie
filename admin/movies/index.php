<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

requireAdmin();

$db = Database::getInstance();

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'created_at';
$order = isset($_GET['order']) ? sanitize($_GET['order']) : 'DESC';

$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = "(title LIKE :search OR tmdb_id LIKE :search)";
    $params['search'] = "%{$search}%";
}

if ($status) {
    $where[] = "status = :status";
    $params['status'] = $status;
}

$whereClause = implode(' AND ', $where);

$allowedSort = ['id', 'title', 'rating', 'views', 'created_at', 'release_date'];
$allowedOrder = ['ASC', 'DESC'];

if (!in_array($sort, $allowedSort)) $sort = 'created_at';
if (!in_array($order, $allowedOrder)) $order = 'DESC';

$countSql = "SELECT COUNT(*) as total FROM movies WHERE {$whereClause}";
$totalMovies = $db->selectOne($countSql, $params)['total'];

$pagination = pagination($page, $totalMovies, ITEMS_PER_PAGE);

$sql = "SELECT * FROM movies 
        WHERE {$whereClause} 
        ORDER BY {$sort} {$order} 
        LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

$movies = $db->select($sql, $params);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $action = $_POST['action'];
    
    if ($action === 'bulk_delete' && isset($_POST['movie_ids'])) {
        $movieIds = array_map('intval', $_POST['movie_ids']);
        foreach ($movieIds as $id) {
            $db->delete('movies', 'id = :id', ['id' => $id]);
            logAdminAction($_SESSION['user_id'], 'deleted movie', 'movie', $id);
        }
        redirect('/admin/movies/?success=Movies deleted successfully');
    }
    
    if ($action === 'bulk_status' && isset($_POST['movie_ids']) && isset($_POST['new_status'])) {
        $movieIds = array_map('intval', $_POST['movie_ids']);
        $newStatus = sanitize($_POST['new_status']);
        foreach ($movieIds as $id) {
            $db->update('movies', ['status' => $newStatus], 'id = :id', ['id' => $id]);
            logAdminAction($_SESSION['user_id'], "changed movie status to {$newStatus}", 'movie', $id);
        }
        redirect('/admin/movies/?success=Status updated successfully');
    }
}

$pageTitle = 'Manage Movies';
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
                <h1>Manage Movies</h1>
                <div class="header-actions">
                    <a href="/admin/import/" class="btn btn-secondary">Import from TMDB</a>
                    <a href="/admin/movies/add.php" class="btn btn-primary">+ Add Movie</a>
                </div>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
            <?php endif; ?>
            
            <div class="filters-bar">
                <form method="GET" class="filters-form">
                    <input type="text" 
                           name="search" 
                           placeholder="Search movies..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="filter-input">
                    
                    <select name="status" class="filter-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    </select>
                    
                    <select name="sort" class="filter-select">
                        <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>Date Added</option>
                        <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>Title</option>
                        <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Rating</option>
                        <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>Views</option>
                        <option value="release_date" <?php echo $sort === 'release_date' ? 'selected' : ''; ?>>Release Date</option>
                    </select>
                    
                    <select name="order" class="filter-select">
                        <option value="DESC" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                        <option value="ASC" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="/admin/movies/" class="btn btn-secondary">Reset</a>
                </form>
            </div>
            
            <form method="POST" id="bulkForm" class="bulk-actions-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="bulk-actions">
                    <label>
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                        Select All
                    </label>
                    
                    <div class="bulk-buttons">
                        <select name="new_status" id="bulkStatus">
                            <option value="">Change Status...</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="processing">Processing</option>
                        </select>
                        <button type="button" onclick="bulkAction('bulk_status')" class="btn btn-sm btn-secondary">Apply</button>
                        <button type="button" onclick="bulkAction('bulk_delete')" class="btn btn-sm btn-danger">Delete Selected</button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th width="40"><input type="checkbox" id="selectAllTable" onchange="toggleSelectAll(this)"></th>
                                <th>ID</th>
                                <th>Movie</th>
                                <th>TMDB ID</th>
                                <th>Rating</th>
                                <th>Views</th>
                                <th>Status</th>
                                <th>Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movies)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No movies found</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($movies as $movie): ?>
                            <tr>
                                <td><input type="checkbox" name="movie_ids[]" value="<?php echo $movie['id']; ?>" class="movie-checkbox"></td>
                                <td>#<?php echo $movie['id']; ?></td>
                                <td>
                                    <div class="movie-cell">
                                        <img src="<?php echo getTMDBImageUrl($movie['poster_path'], 'w92'); ?>" 
                                             alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                             class="cell-poster">
                                        <div>
                                            <div class="cell-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                            <div class="cell-meta"><?php echo formatDate($movie['release_date'], 'Y'); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $movie['tmdb_id'] ?? 'N/A'; ?></td>
                                <td>⭐ <?php echo $movie['rating']; ?></td>
                                <td><?php echo formatNumber($movie['views']); ?></td>
                                <td><span class="status-badge status-<?php echo $movie['status']; ?>"><?php echo $movie['status']; ?></span></td>
                                <td><?php echo timeAgo($movie['created_at']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/watch.php?id=<?php echo $movie['id']; ?>" 
                                           class="btn-icon" 
                                           title="View" 
                                           target="_blank">👁️</a>
                                        <a href="/admin/movies/edit.php?id=<?php echo $movie['id']; ?>" 
                                           class="btn-icon" 
                                           title="Edit">✏️</a>
                                        <button type="button" 
                                                onclick="deleteMovie(<?php echo $movie['id']; ?>)" 
                                                class="btn-icon btn-danger" 
                                                title="Delete">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="pagination">
                <?php if ($pagination['has_prev']): ?>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" 
                   class="page-btn">← Previous</a>
                <?php endif; ?>
                
                <div class="page-numbers">
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($pagination['total_pages'], $page + 2);
                    
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" 
                       class="page-num <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($pagination['has_next']): ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" 
                   class="page-btn">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="table-info">
                Showing <?php echo $pagination['offset'] + 1; ?> to 
                <?php echo min($pagination['offset'] + $pagination['per_page'], $totalMovies); ?> 
                of <?php echo $totalMovies; ?> movies
            </div>
        </main>
    </div>
    
    <script src="/assets/js/admin.js"></script>
    <script>
        function toggleSelectAll(checkbox) {
            const checkboxes = document.querySelectorAll('.movie-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
        
        function bulkAction(action) {
            const form = document.getElementById('bulkForm');
            const checked = document.querySelectorAll('.movie-checkbox:checked');
            
            if (checked.length === 0) {
                alert('Please select at least one movie');
                return;
            }
            
            if (action === 'bulk_delete') {
                if (!confirm('Are you sure you want to delete the selected movies?')) {
                    return;
                }
            }
            
            if (action === 'bulk_status') {
                const status = document.getElementById('bulkStatus').value;
                if (!status) {
                    alert('Please select a status');
                    return;
                }
            }
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = action;
            form.appendChild(actionInput);
            
            form.submit();
        }
        
        function deleteMovie(id) {
            if (!confirm('Are you sure you want to delete this movie?')) {
                return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="bulk_delete">
                <input type="hidden" name="movie_ids[]" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
