<?php
/**
 * YouTube API Integration Class
 * Handles YouTube video search and metadata extraction
 */

class YouTube {
    private $apiKey;
    private $apiUrl;
    private $db;
    private $maxRetries = 3;
    
    public function __construct() {
        $this->apiKey = YOUTUBE_API_KEY;
        $this->apiUrl = YOUTUBE_API_URL;
        $this->db = Database::getInstance();
        
        if (empty($this->apiKey)) {
            throw new Exception('YouTube API key is not configured');
        }
    }
    
    private function makeRequest($endpoint, $params = [], $useCache = true) {
        $params['key'] = $this->apiKey;
        $url = $this->apiUrl . $endpoint . '?' . http_build_query($params);
        
        $cacheKey = md5($url);
        
        if ($useCache && ENABLE_CACHE) {
            $cached = $this->getFromCache($cacheKey);
            if ($cached) {
                return $cached;
            }
        }
        
        logApiCall('YouTube', $endpoint, $params);
        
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
                    
                    if (isset($data['error'])) {
                        throw new Exception($data['error']['message'] ?? 'YouTube API Error');
                    }
                    
                    if ($useCache && ENABLE_CACHE) {
                        $this->saveToCache($cacheKey, $data, 'youtube');
                    }
                    
                    return $data;
                } elseif ($httpCode === 403) {
                    throw new Exception('API quota exceeded or invalid API key');
                } elseif ($httpCode === 404) {
                    return null;
                } else {
                    throw new Exception("HTTP Error: {$httpCode}");
                }
                
            } catch (Exception $e) {
                logError("YouTube API Error (Attempt {$retry}): " . $e->getMessage(), 'api');
                
                if ($retry === $this->maxRetries - 1) {
                    throw $e;
                }
                
                sleep(pow(2, $retry));
            }
            
            $retry++;
        }
        
        throw new Exception('Max retries exceeded');
    }
    
    public function searchVideos($query, $maxResults = 10, $type = 'video') {
        return $this->makeRequest('/search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => $type,
            'maxResults' => $maxResults,
            'order' => 'relevance',
            'videoEmbeddable' => 'true',
            'videoSyndicated' => 'true'
        ]);
    }
    
    public function searchMovieTrailer($movieTitle, $year = null) {
        $query = $movieTitle . ' official trailer';
        if ($year) {
            $query .= ' ' . $year;
        }
        
        return $this->searchVideos($query, 5);
    }
    
    public function searchFullMovie($movieTitle, $year = null) {
        $query = $movieTitle . ' full movie';
        if ($year) {
            $query .= ' ' . $year;
        }
        
        return $this->searchVideos($query, 10);
    }
    
    public function getVideoDetails($videoId) {
        return $this->makeRequest('/videos', [
            'part' => 'snippet,contentDetails,statistics',
            'id' => $videoId
        ]);
    }
    
    public function getMultipleVideoDetails($videoIds) {
        if (is_array($videoIds)) {
            $videoIds = implode(',', $videoIds);
        }
        
        return $this->makeRequest('/videos', [
            'part' => 'snippet,contentDetails,statistics',
            'id' => $videoIds
        ]);
    }
    
    public function parseVideoDuration($duration) {
        preg_match('/PT(\d+H)?(\d+M)?(\d+S)?/', $duration, $matches);
        
        $hours = isset($matches[1]) ? (int)str_replace('H', '', $matches[1]) : 0;
        $minutes = isset($matches[2]) ? (int)str_replace('M', '', $matches[2]) : 0;
        $seconds = isset($matches[3]) ? (int)str_replace('S', '', $matches[3]) : 0;
        
        return ($hours * 3600) + ($minutes * 60) + $seconds;
    }
    
    public function extractVideoId($url) {
        $patterns = [
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]+)/',
            '/youtu\.be\/([a-zA-Z0-9_-]+)/',
            '/youtube\.com\/v\/([a-zA-Z0-9_-]+)/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            return $url;
        }
        
        return null;
    }
    
    public function getThumbnailUrl($videoId, $quality = 'maxresdefault') {
        $qualities = ['maxresdefault', 'sddefault', 'hqdefault', 'mqdefault', 'default'];
        
        if (!in_array($quality, $qualities)) {
            $quality = 'maxresdefault';
        }
        
        return "https://img.youtube.com/vi/{$videoId}/{$quality}.jpg";
    }
    
    public function getEmbedUrl($videoId, $autoplay = false, $controls = true) {
        $params = [
            'autoplay' => $autoplay ? 1 : 0,
            'controls' => $controls ? 1 : 0,
            'rel' => 0,
            'modestbranding' => 1
        ];
        
        return 'https://www.youtube.com/embed/' . $videoId . '?' . http_build_query($params);
    }
    
    public function parseSearchResults($results) {
        if (!isset($results['items']) || empty($results['items'])) {
            return [];
        }
        
        $videos = [];
        foreach ($results['items'] as $item) {
            $videoId = null;
            
            if (isset($item['id']['videoId'])) {
                $videoId = $item['id']['videoId'];
            } elseif (isset($item['id']) && is_string($item['id'])) {
                $videoId = $item['id'];
            }
            
            if (!$videoId) continue;
            
            $videos[] = [
                'id' => $videoId,
                'title' => $item['snippet']['title'] ?? '',
                'description' => $item['snippet']['description'] ?? '',
                'thumbnail' => $item['snippet']['thumbnails']['high']['url'] ?? 
                              $this->getThumbnailUrl($videoId),
                'channel' => $item['snippet']['channelTitle'] ?? '',
                'published_at' => $item['snippet']['publishedAt'] ?? '',
                'embed_url' => $this->getEmbedUrl($videoId)
            ];
        }
        
        return $videos;
    }
    
    public function autoLinkYouTubeToMovie($movieId) {
        try {
            $movie = $this->db->selectOne(
                "SELECT title, release_date, youtube_id FROM movies WHERE id = :id",
                ['id' => $movieId]
            );
            
            if (!$movie || !empty($movie['youtube_id'])) {
                return false;
            }
            
            $year = $movie['release_date'] ? date('Y', strtotime($movie['release_date'])) : null;
            
            $trailerResults = $this->searchMovieTrailer($movie['title'], $year);
            
            if (isset($trailerResults['items'][0])) {
                $videoId = $trailerResults['items'][0]['id']['videoId'] ?? null;
                
                if ($videoId) {
                    $this->db->update(
                        'movies',
                        ['youtube_id' => $videoId],
                        'id = :id',
                        ['id' => $movieId]
                    );
                    
                    return $videoId;
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            logError("Failed to auto-link YouTube for movie {$movieId}: " . $e->getMessage());
            return false;
        }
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
    
    private function saveToCache($key, $data, $type = 'youtube') {
        try {
            $expiresAt = date('Y-m-d H:i:s', time() + YOUTUBE_CACHE_DURATION);
            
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
