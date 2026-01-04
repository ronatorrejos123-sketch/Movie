<?php
$playerType = 'iframe';
$videoSrc = '';

if ($defaultServer === 'youtube' && $movie['youtube_id']) {
    $playerType = 'youtube';
    $videoSrc = "https://www.youtube.com/embed/{$movie['youtube_id']}?autoplay=1&rel=0&modestbranding=1";
    
} elseif ($defaultServer === 'direct' && $movie['video_url']) {
    $videoType = $movie['video_type'];
    
    if ($videoType === 'mpd' && ENABLE_SHAKA_PLAYER) {
        $playerType = 'shaka';
        $videoSrc = $movie['video_url'];
    } elseif (in_array($videoType, ['mp4', 'webm']) && ENABLE_PLYR) {
        $playerType = 'plyr';
        $videoSrc = $movie['video_url'];
    } else {
        $playerType = 'iframe';
        $videoSrc = $movie['video_url'];
    }
    
} else {
    $selectedServer = null;
    foreach ($servers as $server) {
        if ($server['slug'] === $defaultServer) {
            $selectedServer = $server;
            break;
        }
    }
    
    if ($selectedServer) {
        $videoSrc = str_replace('{tmdb_id}', $movie['tmdb_id'], $selectedServer['url_pattern']);
    }
}
?>

<?php if ($playerType === 'plyr'): ?>
<video id="player" controls crossorigin playsinline>
    <source src="<?php echo htmlspecialchars($videoSrc); ?>" 
            type="video/<?php echo $movie['video_type']; ?>">
    Your browser does not support HTML5 video.
</video>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const player = new Plyr('#player', {
        controls: [
            'play-large', 'play', 'progress', 'current-time', 'mute', 'volume',
            'captions', 'settings', 'pip', 'airplay', 'fullscreen'
        ],
        settings: ['captions', 'quality', 'speed'],
        quality: {
            default: 1080,
            options: [4320, 2880, 2160, 1440, 1080, 720, 576, 480, 360, 240]
        },
        i18n: {
            restart: 'Restart',
            rewind: 'Rewind {seektime}s',
            play: 'Play',
            pause: 'Pause',
            fastForward: 'Forward {seektime}s',
            seek: 'Seek',
            seekLabel: '{currentTime} of {duration}',
            played: 'Played',
            buffered: 'Buffered',
            currentTime: 'Current time',
            duration: 'Duration',
            volume: 'Volume',
            mute: 'Mute',
            unmute: 'Unmute',
            enableCaptions: 'Enable captions',
            disableCaptions: 'Disable captions',
            download: 'Download',
            enterFullscreen: 'Enter fullscreen',
            exitFullscreen: 'Exit fullscreen',
            settings: 'Settings',
            menuBack: 'Go back to previous menu',
            speed: 'Speed',
            normal: 'Normal',
            quality: 'Quality',
            loop: 'Loop'
        }
    });
});
</script>

<?php elseif ($playerType === 'shaka'): ?>
<video id="shakaPlayer" 
       controls 
       crossorigin 
       playsinline 
       poster="<?php echo getTMDBImageUrl($movie['backdrop_path'], 'original'); ?>">
</video>
<script>
document.addEventListener('DOMContentLoaded', async function() {
    if (!shaka.Player.isBrowserSupported()) {
        console.error('Shaka Player not supported');
        return;
    }
    
    const video = document.getElementById('shakaPlayer');
    const player = new shaka.Player(video);
    
    player.addEventListener('error', onErrorEvent);
    
    <?php if (DRM_ENABLED && !empty(DRM_LICENSE_URL)): ?>
    player.configure({
        drm: {
            servers: {
                'com.widevine.alpha': '<?php echo DRM_LICENSE_URL; ?>'
            }
        }
    });
    <?php endif; ?>
    
    try {
        await player.load('<?php echo htmlspecialchars($videoSrc); ?>');
        console.log('Video loaded successfully');
    } catch (error) {
        onError(error);
    }
    
    function onErrorEvent(event) {
        onError(event.detail);
    }
    
    function onError(error) {
        console.error('Shaka Error:', error);
    }
    
    const plyrInstance = new Plyr(video, {
        controls: [
            'play-large', 'play', 'progress', 'current-time', 'mute', 'volume',
            'captions', 'settings', 'pip', 'airplay', 'fullscreen'
        ]
    });
});
</script>

<?php else: ?>
<iframe id="videoFrame"
        src="<?php echo htmlspecialchars($videoSrc); ?>"
        frameborder="0"
        allowfullscreen
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        loading="lazy">
</iframe>
<?php endif; ?>
