<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$db = Database::getInstance();

if (!isset($_GET['id'])) {
    redirect('/');
}

$movieId = intval($_GET['id']);

$movie = $db->selectOne(
    "SELECT * FROM movies WHERE id = :id AND status = 'active'",
    ['id' => $movieId]
);

if (!$movie) {
    redirect('/');
}

$genres = json_decode($movie['genres'], true) ?? [];
$cast = json_decode($movie['cast'], true) ?? [];
$directors = json_decode($movie['directors'], true) ?? [];

$similarMovies = $db->select(
    "SELECT * FROM movies 
     WHERE status = 'active' AND id != :id 
     ORDER BY popularity DESC LIMIT 12",
    ['id' => $movieId]
);

$pageTitle = htmlspecialchars($movie['title']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars(substr($movie['overview'], 0, 160)); ?>">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars(substr($movie['overview'], 0, 160)); ?>">
    <meta property="og:image" content="<?php echo getTMDBImageUrl($movie['poster_path'], 'w500'); ?>">
    <meta property="og:type" content="video.movie">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/player.css">
    <link rel="manifest" href="/pwa/manifest.json">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="movie-detail-page">
        <div class="movie-backdrop" style="background-image: url('<?php echo getTMDBImageUrl($movie['backdrop_path'], 'original'); ?>');">
            <div class="backdrop-overlay"></div>
        </div>
        
        <div class="container">
            <div class="movie-detail-content">
                <div class="movie-poster-section">
                    <img src="<?php echo getTMDBImageUrl($movie['poster_path'], 'w500'); ?>" 
                         alt="<?php echo $pageTitle; ?>"
                         class="detail-poster">
                </div>
                
                <div class="movie-info-section">
                    <h1 class="detail-title"><?php echo $pageTitle; ?></h1>
                    
                    <?php if ($movie['original_title'] !== $movie['title']): ?>
                    <p class="original-title"><?php echo htmlspecialchars($movie['original_title']); ?></p>
                    <?php endif; ?>
                    
                    <div class="detail-meta">
                        <span class="rating">⭐ <?php echo $movie['rating']; ?>/10</span>
                        <span class="votes">(<?php echo formatNumber($movie['vote_count']); ?> votes)</span>
                        <span class="year"><?php echo formatDate($movie['release_date'], 'Y'); ?></span>
                        <span class="runtime"><?php echo formatRuntime($movie['runtime']); ?></span>
                        <span class="views">👁 <?php echo formatNumber($movie['views']); ?></span>
                    </div>
                    
                    <?php if (!empty($genres)): ?>
                    <div class="genres">
                        <?php foreach ($genres as $genre): ?>
                        <span class="genre-tag"><?php echo htmlspecialchars($genre); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-actions">
                        <a href="/watch.php?id=<?php echo $movie['id']; ?>" class="btn btn-primary btn-large">
                            ▶ Watch Now
                        </a>
                        <?php if ($movie['youtube_id']): ?>
                        <a href="https://www.youtube.com/watch?v=<?php echo $movie['youtube_id']; ?>" 
                           class="btn btn-secondary btn-large" 
                           target="_blank">
                            🎬 Watch Trailer
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="detail-overview">
                        <h3>Overview</h3>
                        <p><?php echo nl2br(htmlspecialchars($movie['overview'])); ?></p>
                    </div>
                    
                    <?php if (!empty($directors)): ?>
                    <div class="detail-info-item">
                        <strong>Director:</strong> 
                        <?php echo htmlspecialchars(implode(', ', $directors)); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-info-item">
                        <strong>Release Date:</strong> 
                        <?php echo formatDate($movie['release_date'], 'F d, Y'); ?>
                    </div>
                    
                    <div class="detail-info-item">
                        <strong>Status:</strong> 
                        <?php echo htmlspecialchars(ucfirst($movie['status'])); ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($cast)): ?>
            <section class="cast-section">
                <h2>Cast</h2>
                <div class="cast-grid">
                    <?php foreach (array_slice($cast, 0, 12) as $actor): ?>
                    <div class="cast-member">
                        <?php if ($actor['profile_path']): ?>
                        <img src="<?php echo getTMDBImageUrl($actor['profile_path'], 'w185'); ?>" 
                             alt="<?php echo htmlspecialchars($actor['name']); ?>"
                             loading="lazy">
                        <?php else: ?>
                        <div class="no-photo">👤</div>
                        <?php endif; ?>
                        <div class="cast-info">
                            <div class="actor-name"><?php echo htmlspecialchars($actor['name']); ?></div>
                            <div class="character-name"><?php echo htmlspecialchars($actor['character']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
            
            <?php if (!empty($similarMovies)): ?>
            <section class="similar-movies">
                <h2>Similar Movies</h2>
                <div class="movies-grid">
                    <?php foreach ($similarMovies as $similar): ?>
                    <div class="movie-card">
                        <a href="/movie.php?id=<?php echo $similar['id']; ?>" class="movie-link">
                            <div class="movie-poster">
                                <img src="<?php echo getTMDBImageUrl($similar['poster_path'], 'w500'); ?>" 
                                     alt="<?php echo htmlspecialchars($similar['title']); ?>"
                                     loading="lazy">
                                <div class="movie-overlay">
                                    <button class="play-btn" onclick="event.preventDefault(); playMovie(<?php echo $similar['id']; ?>)">▶</button>
                                </div>
                            </div>
                            <div class="movie-info">
                                <h3 class="movie-title"><?php echo htmlspecialchars($similar['title']); ?></h3>
                                <div class="movie-meta">
                                    <span class="rating">⭐ <?php echo $similar['rating']; ?></span>
                                    <span class="year"><?php echo formatDate($similar['release_date'], 'Y'); ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="/assets/js/main.js"></script>
    <script>
        function playMovie(movieId) {
            window.location.href = '/watch.php?id=' + movieId;
        }
    </script>
</body>
</html>
