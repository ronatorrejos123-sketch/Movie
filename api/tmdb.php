<?php
/**
 * TMDB API Integration Class
 * Handles all interactions with The Movie Database API
 */

class TMDB {
    private $apiKey;
    private $apiUrl;
    private $db;
    private $maxRetries = 3;
    private $retryDelay = 1;
    
    public function __construct() {
        $this->apiKey = TMDB_API_KEY;
        $this->apiUrl = TMDB_API_URL;
        $this->db = Database::getInstance();
        
        if (empty($this->apiKey)) {
            throw new Exception('TMDB API key is not configured');
        }
    }
    
    private function makeRequest($endpoint, $params = [], $useCache = true) {
        $params['api_key'] = $this->apiKey;
        $url = $this->apiUrl . $endpoint . '?' . http_build_query($params);
        
        $cacheKey = md5($url);
        
        if ($useCache && ENABLE_CACHE) {
            $cached = $this->getFromCache($cacheKey);
            if ($cached) {
                return $cached;
            }
        }
        
        logApiCall('TMDB', $endpoint, $params);
        
        $retry = 0;
        while ($retry < $this->maxRetries) {
            try {
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_USERAGENT => 'MovieStream/1.0'
                ]);
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($error) {
                    throw new Exception("cURL Error: {$error}");
                }
                
                if ($httpCode === 200) {
                    $data = json_decode($response, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw new Exception('Invalid JSON response');
                    }
                    
                    if ($useCache && ENABLE_CACHE) {
                        $this->saveToCache($cacheKey, $data, 'tmdb');
                    }
                    
                    return $data;
                } elseif ($httpCode === 429) {
                    sleep(pow(2, $retry));
                } elseif ($httpCode === 404) {
                    return null;
                } else {
                    throw new Exception("HTTP Error: {$httpCode}");
                }
                
            } catch (Exception $e) {
                logError("TMDB API Error (Attempt {$retry}): " . $e->getMessage(), 'api');
                
                if ($retry === $this->maxRetries - 1) {
                    throw $e;
                }
                
                sleep($this->retryDelay * ($retry + 1));
            }
            
            $retry++;
        }
        
        throw new Exception('Max retries exceeded');
    }
    
    public function searchMovies($query, $page = 1) {
        return $this->makeRequest('/search/movie', [
            'query' => $query,
            'page' => $page,
            'include_adult' => false
        ]);
    }
    
    public function getMovieDetails($tmdbId) {
        return $this->makeRequest("/movie/{$tmdbId}", [
            'append_to_response' => 'credits,videos,similar,keywords'
        ]);
    }
    
    public function getPopularMovies($page = 1) {
        return $this->makeRequest('/movie/popular', ['page' => $page]);
    }
    
    public function getTrendingMovies($timeWindow = 'week') {
        return $this->makeRequest("/trending/movie/{$timeWindow}");
    }
    
    public function getTopRatedMovies($page = 1) {
        return $this->makeRequest('/movie/top_rated', ['page' => $page]);
    }
    
    public function getNowPlayingMovies($page = 1) {
        return $this->makeRequest('/movie/now_playing', ['page' => $page]);
    }
    
    public function getUpcomingMovies($page = 1) {
        return $this->makeRequest('/movie/upcoming', ['page' => $page]);
    }
    
    public function discoverMovies($filters = []) {
        $defaultFilters = [
            'sort_by' => 'popularity.desc',
            'include_adult' => false,
            'page' => 1
        ];
        
        $params = array_merge($defaultFilters, $filters);
        return $this->makeRequest('/discover/movie', $params);
    }
    
    public function getGenres() {
        return $this->makeRequest('/genre/movie/list');
    }
    
    public function parseMovieData($tmdbData) {
        if (!$tmdbData) {
            return null;
        }
        
        $genres = [];
        if (isset($tmdbData['genres'])) {
            foreach ($tmdbData['genres'] as $genre) {
                $genres[] = $genre['name'];
            }
        }
        
        $cast = [];
        if (isset($tmdbData['credits']['cast'])) {
            foreach (array_slice($tmdbData['credits']['cast'], 0, 10) as $actor) {
                $cast[] = [
                    'name' => $actor['name'],
                    'character' => $actor['character'] ?? '',
                    'profile_path' => $actor['profile_path'] ?? null
                ];
            }
        }
        
        $directors = [];
        if (isset($tmdbData['credits']['crew'])) {
            foreach ($tmdbData['credits']['crew'] as $crew) {
                if ($crew['job'] === 'Director') {
                    $directors[] = $crew['name'];
                }
            }
        }
        
        $youtubeId = null;
        if (isset($tmdbData['videos']['results'])) {
            foreach ($tmdbData['videos']['results'] as $video) {
                if ($video['site'] === 'YouTube' && 
                    ($video['type'] === 'Trailer' || $video['type'] === 'Teaser')) {
                    $youtubeId = $video['key'];
                    break;
                }
            }
        }
        
        return [
            'tmdb_id' => $tmdbData['id'],
            'title' => $tmdbData['title'] ?? '',
            'original_title' => $tmdbData['original_title'] ?? '',
            'slug' => generateSlug($tmdbData['title'] ?? ''),
            'overview' => $tmdbData['overview'] ?? '',
            'poster_path' => $tmdbData['poster_path'] ?? null,
            'backdrop_path' => $tmdbData['backdrop_path'] ?? null,
            'release_date' => $tmdbData['release_date'] ?? null,
            'runtime' => $tmdbData['runtime'] ?? 0,
            'rating' => $tmdbData['vote_average'] ?? 0.0,
            'vote_count' => $tmdbData['vote_count'] ?? 0,
            'popularity' => $tmdbData['popularity'] ?? 0.0,
            'genres' => json_encode($genres),
            'cast' => json_encode($cast),
            'directors' => json_encode($directors),
            'youtube_id' => $youtubeId
        ];
    }
    
    public function importMovie($tmdbId) {
        try {
            $movieData = $this->getMovieDetails($tmdbId);
            
            if (!$movieData) {
                throw new Exception('Movie not found on TMDB');
            }
            
            $parsedData = $this->parseMovieData($movieData);
            
            $existingMovie = $this->db->selectOne(
                "SELECT id FROM movies WHERE tmdb_id = :tmdb_id",
                ['tmdb_id' => $tmdbId]
            );
            
            if ($existingMovie) {
                $movieId = $existingMovie['id'];
                $this->db->update('movies', $parsedData, 'id = :id', ['id' => $movieId]);
            } else {
                $movieId = $this->db->insert('movies', $parsedData);
            }
            
            return $movieId;
            
        } catch (Exception $e) {
            logError("Failed to import movie {$tmdbId}: " . $e->getMessage(), 'import');
            throw $e;
        }
    }
    
    public function bulkImportMovies($tmdbIds) {
        $results = [
            'success' => [],
            'failed' => []
        ];
        
        foreach ($tmdbIds as $tmdbId) {
            try {
                $movieId = $this->importMovie($tmdbId);
                $results['success'][] = [
                    'tmdb_id' => $tmdbId,
                    'movie_id' => $movieId
                ];
                
                sleep(0.25);
                
            } catch (Exception $e) {
                $results['failed'][] = [
                    'tmdb_id' => $tmdbId,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
    
    private function getFromCache($key) {
        try {
            $sql = "SELECT cache_data FROM api_cache 
                    WHERE cache_key = :key AND expires_at > NOW()";
            $result = $this->db->selectOne($sql, ['key' => $key]);
            
            if ($result) {
                return json_decode($result['cache_data'], true);
            }
        } catch (Exception $e) {
            logError("Cache read error: " . $e->getMessage());
        }
        
        return null;
    }
    
    private function saveToCache($key, $data, $type = 'tmdb') {
        try {
            $expiresAt = date('Y-m-d H:i:s', time() + TMDB_CACHE_DURATION);
            
            $this->db->query(
                "INSERT INTO api_cache (cache_key, cache_data, cache_type, expires_at) 
                 VALUES (:key, :data, :type, :expires) 
                 ON DUPLICATE KEY UPDATE 
                 cache_data = :data, expires_at = :expires",
                [
                    'key' => $key,
                    'data' => json_encode($data),
                    'type' => $type,
                    'expires' => $expiresAt
                ]
            );
        } catch (Exception $e) {
            logError("Cache write error: " . $e->getMessage());
        }
    }
}
