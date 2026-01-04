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

$db->query("UPDATE movies SET views = views + 1 WHERE id = :id", ['id' => $movieId]);

$servers = $db->select(
    "SELECT * FROM streaming_servers WHERE enabled = TRUE ORDER BY priority ASC"
);

$defaultServer = isset($_GET['server']) ? sanitize($_GET['server']) : 
                 ($servers[0]['slug'] ?? 'vidsrc');

$genres = json_decode($movie['genres'], true) ?? [];
$cast = json_decode($movie['cast'], true) ?? [];

$similarMovies = $db->select(
    "SELECT * FROM movies 
     WHERE status = 'active' AND id != :id 
     ORDER BY popularity DESC LIMIT 6",
    ['id' => $movieId]
);

$pageTitle = htmlspecialchars($movie['title']) . ' - Watch Online';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Watch <?php echo htmlspecialchars($movie['title']); ?> online for free. <?php echo htmlspecialchars(substr($movie['overview'], 0, 150)); ?>">
    <meta name="theme-color" content="<?php echo PWA_THEME_COLOR; ?>">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/player.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
    <link rel="manifest" href="/pwa/manifest.json">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="watch-page">
        <div class="container">
            <div class="player-section">
                <div class="player-container">
                    <div class="server-selector">
                        <label>Server:</label>
                        <select id="serverSelect" onchange="changeServer(this.value)">
                            <?php foreach ($servers as $server): ?>
                            <option value="<?php echo $server['slug']; ?>" 
                                    <?php echo $defaultServer === $server['slug'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($server['name']); ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($movie['youtube_id']): ?>
                            <option value="youtube" <?php echo $defaultServer === 'youtube' ? 'selected' : ''; ?>>
                                YouTube
                            </option>
                            <?php endif; ?>
                            <?php if ($movie['video_url'] && $movie['video_type'] !== 'embed'): ?>
                            <option value="direct" <?php echo $defaultServer === 'direct' ? 'selected' : ''; ?>>
                                Direct Play
                            </option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div id="playerWrapper" class="player-wrapper">
                        <?php include 'player/player.php'; ?>
                    </div>
                </div>
                
                <div class="movie-details">
                    <h1 class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></h1>
                    
                    <div class="movie-meta-info">
                        <span class="rating">⭐ <?php echo $movie['rating']; ?>/10</span>
                        <span class="year"><?php echo formatDate($movie['release_date'], 'Y'); ?></span>
                        <span class="runtime"><?php echo formatRuntime($movie['runtime']); ?></span>
                        <span class="views">👁 <?php echo formatNumber($movie['views']); ?> views</span>
                    </div>
                    
                    <?php if (!empty($genres)): ?>
                    <div class="genres">
                        <?php foreach ($genres as $genre): ?>
                        <span class="genre-tag"><?php echo htmlspecialchars($genre); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="overview">
                        <h3>Overview</h3>
                        <p><?php echo htmlspecialchars($movie['overview']); ?></p>
                    </div>
                    
                    <?php if (!empty($cast)): ?>
                    <div class="cast-section">
                        <h3>Cast</h3>
                        <div class="cast-grid">
                            <?php foreach (array_slice($cast, 0, 6) as $actor): ?>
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
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($similarMovies)): ?>
            <section class="similar-movies">
                <h2>You May Also Like</h2>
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
    
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/shaka-player@4.3.5/dist/shaka-player.compiled.js"></script>
    <script src="/assets/js/player.js"></script>
    <script>
        function changeServer(server) {
            const url = new URL(window.location.href);
            url.searchParams.set('server', server);
            window.location.href = url.toString();
        }
        
        function playMovie(movieId) {
            window.location.href = '/watch.php?id=' + movieId;
        }
    </script>
</body>
</html>
