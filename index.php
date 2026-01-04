<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$db = Database::getInstance();

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$genre = isset($_GET['genre']) ? sanitize($_GET['genre']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'popularity';

$where = ["status = 'active'"];
$params = [];

if ($search) {
    $where[] = "(title LIKE :search OR overview LIKE :search)";
    $params['search'] = "%{$search}%";
}

if ($genre) {
    $where[] = "JSON_CONTAINS(genres, :genre)";
    $params['genre'] = json_encode($genre);
}

$whereClause = implode(' AND ', $where);

$sortOptions = [
    'popularity' => 'popularity DESC',
    'rating' => 'rating DESC',
    'release_date' => 'release_date DESC',
    'title' => 'title ASC',
    'views' => 'views DESC'
];

$orderBy = $sortOptions[$sort] ?? $sortOptions['popularity'];

$countSql = "SELECT COUNT(*) as total FROM movies WHERE {$whereClause}";
$totalMovies = $db->selectOne($countSql, $params)['total'];

$pagination = pagination($page, $totalMovies, ITEMS_PER_PAGE);

$sql = "SELECT * FROM movies 
        WHERE {$whereClause} 
        ORDER BY {$orderBy} 
        LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

$movies = $db->select($sql, $params);

$featuredMovies = $db->select(
    "SELECT * FROM movies WHERE status = 'active' AND featured = TRUE 
     ORDER BY popularity DESC LIMIT 5"
);

$pageTitle = $search ? "Search: {$search}" : "Browse Movies";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Stream the latest movies online. Watch HD movies for free.">
    <meta name="theme-color" content="<?php echo PWA_THEME_COLOR; ?>">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="manifest" href="/pwa/manifest.json">
    <link rel="icon" type="image/png" href="/assets/icons/icon-192x192.png">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192x192.png">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main-content">
        <?php if (!empty($featuredMovies) && !$search): ?>
        <section class="hero-slider">
            <div class="slider-container">
                <?php foreach ($featuredMovies as $index => $movie): ?>
                <div class="hero-slide <?php echo $index === 0 ? 'active' : ''; ?>" 
                     style="background-image: url('<?php echo getTMDBImageUrl($movie['backdrop_path'], 'original'); ?>');">
                    <div class="hero-content">
                        <h1 class="hero-title"><?php echo htmlspecialchars($movie['title']); ?></h1>
                        <div class="hero-meta">
                            <span class="rating">⭐ <?php echo $movie['rating']; ?></span>
                            <span class="year"><?php echo formatDate($movie['release_date'], 'Y'); ?></span>
                            <span class="runtime"><?php echo formatRuntime($movie['runtime']); ?></span>
                        </div>
                        <p class="hero-description"><?php echo htmlspecialchars(substr($movie['overview'], 0, 200)) . '...'; ?></p>
                        <div class="hero-actions">
                            <a href="/watch.php?id=<?php echo $movie['id']; ?>" class="btn btn-primary">
                                ▶ Watch Now
                            </a>
                            <a href="/movie.php?id=<?php echo $movie['id']; ?>" class="btn btn-secondary">
                                ℹ More Info
                            </a>
                        </div>
                    </div>
                    <div class="hero-overlay"></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="slider-controls">
                <button class="slider-btn prev" onclick="changeSlide(-1)">❮</button>
                <button class="slider-btn next" onclick="changeSlide(1)">❯</button>
            </div>
            <div class="slider-dots">
                <?php foreach ($featuredMovies as $index => $movie): ?>
                <span class="dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="goToSlide(<?php echo $index; ?>)"></span>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <section class="movies-section">
            <div class="container">
                <div class="section-header">
                    <h2><?php echo $pageTitle; ?></h2>
                    <div class="filters">
                        <div class="sort-filter">
                            <label for="sort">Sort by:</label>
                            <select id="sort" onchange="updateSort(this.value)">
                                <option value="popularity" <?php echo $sort === 'popularity' ? 'selected' : ''; ?>>Most Popular</option>
                                <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                                <option value="release_date" <?php echo $sort === 'release_date' ? 'selected' : ''; ?>>Latest Release</option>
                                <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>Most Viewed</option>
                                <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>Title (A-Z)</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="movies-grid">
                    <?php if (empty($movies)): ?>
                    <div class="no-results">
                        <p>No movies found. Try adjusting your search or filters.</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($movies as $movie): ?>
                    <div class="movie-card">
                        <a href="/movie.php?id=<?php echo $movie['id']; ?>" class="movie-link">
                            <div class="movie-poster">
                                <img src="<?php echo getTMDBImageUrl($movie['poster_path'], 'w500'); ?>" 
                                     alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                     loading="lazy">
                                <div class="movie-overlay">
                                    <button class="play-btn" onclick="event.preventDefault(); playMovie(<?php echo $movie['id']; ?>)">▶</button>
                                </div>
                            </div>
                            <div class="movie-info">
                                <h3 class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></h3>
                                <div class="movie-meta">
                                    <span class="rating">⭐ <?php echo $movie['rating']; ?></span>
                                    <span class="year"><?php echo formatDate($movie['release_date'], 'Y'); ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>" class="page-btn">← Previous</a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($pagination['total_pages'], $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>" 
                           class="page-num <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($pagination['has_next']): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>" class="page-btn">Next →</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="/assets/js/main.js"></script>
    <script>
        function updateSort(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', value);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }
        
        function playMovie(movieId) {
            window.location.href = '/watch.php?id=' + movieId;
        }
    </script>
</body>
</html>
