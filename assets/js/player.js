/**
 * Video Player JavaScript
 * Handles player initialization and functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    initializePlayers();
    trackWatchProgress();
});

function initializePlayers() {
    const plyrPlayer = document.getElementById('player');
    if (plyrPlayer && typeof Plyr !== 'undefined') {
        const player = new Plyr(plyrPlayer, {
            controls: [
                'play-large',
                'play',
                'progress',
                'current-time',
                'duration',
                'mute',
                'volume',
                'captions',
                'settings',
                'pip',
                'airplay',
                'fullscreen'
            ],
            settings: ['captions', 'quality', 'speed'],
            quality: {
                default: 1080,
                options: [4320, 2880, 2160, 1440, 1080, 720, 576, 480, 360, 240]
            },
            speed: {
                selected: 1,
                options: [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2]
            },
            keyboard: { focused: true, global: true },
            tooltips: { controls: true, seek: true }
        });
        
        player.on('ready', () => {
            console.log('Plyr player ready');
            restoreWatchProgress(player);
        });
        
        player.on('timeupdate', () => {
            saveWatchProgress(player.currentTime, player.duration);
        });
        
        player.on('ended', () => {
            markAsCompleted();
        });
        
        player.on('error', (event) => {
            console.error('Player error:', event);
            showPlayerError('Failed to load video. Try another server.');
        });
    }
    
    const shakaPlayer = document.getElementById('shakaPlayer');
    if (shakaPlayer && typeof shaka !== 'undefined') {
        initializeShakaPlayer(shakaPlayer);
    }
}

async function initializeShakaPlayer(videoElement) {
    if (!shaka.Player.isBrowserSupported()) {
        console.error('Shaka Player not supported');
        showPlayerError('Your browser does not support this video format.');
        return;
    }
    
    const player = new shaka.Player(videoElement);
    
    player.addEventListener('error', onShakaError);
    
    const manifestUri = videoElement.dataset.src;
    
    try {
        await player.load(manifestUri);
        console.log('Shaka player loaded');
        
        const plyrInstance = new Plyr(videoElement, {
            controls: [
                'play-large',
                'play',
                'progress',
                'current-time',
                'duration',
                'mute',
                'volume',
                'settings',
                'pip',
                'airplay',
                'fullscreen'
            ]
        });
        
        restoreWatchProgress(plyrInstance);
        
    } catch (error) {
        onShakaError(error);
    }
}

function onShakaError(error) {
    console.error('Shaka Error:', error);
    showPlayerError('Failed to load video. Please try another server.');
}

function trackWatchProgress() {
    const movieId = getMovieIdFromUrl();
    if (!movieId) return;
    
    setInterval(() => {
        const player = document.querySelector('video');
        if (player && !player.paused) {
            const progress = {
                movieId: movieId,
                currentTime: player.currentTime,
                duration: player.duration,
                timestamp: Date.now()
            };
            
            localStorage.setItem(`watch_progress_${movieId}`, JSON.stringify(progress));
        }
    }, 10000);
}

function saveWatchProgress(currentTime, duration) {
    const movieId = getMovieIdFromUrl();
    if (!movieId) return;
    
    const progress = {
        movieId: movieId,
        currentTime: currentTime,
        duration: duration,
        percentage: (currentTime / duration) * 100,
        timestamp: Date.now()
    };
    
    localStorage.setItem(`watch_progress_${movieId}`, JSON.stringify(progress));
    
    if (navigator.onLine) {
        sendProgressToServer(progress);
    }
}

function restoreWatchProgress(player) {
    const movieId = getMovieIdFromUrl();
    if (!movieId) return;
    
    const savedProgress = localStorage.getItem(`watch_progress_${movieId}`);
    if (!savedProgress) return;
    
    try {
        const progress = JSON.parse(savedProgress);
        
        if (progress.percentage > 5 && progress.percentage < 95) {
            const continueWatching = confirm(
                `Continue from ${formatTime(progress.currentTime)}?`
            );
            
            if (continueWatching) {
                player.currentTime = progress.currentTime;
            }
        }
    } catch (error) {
        console.error('Failed to restore progress:', error);
    }
}

function sendProgressToServer(progress) {
    fetch('/api/save-progress.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(progress)
    }).catch(error => {
        console.error('Failed to save progress to server:', error);
    });
}

function markAsCompleted() {
    const movieId = getMovieIdFromUrl();
    if (!movieId) return;
    
    localStorage.setItem(`movie_completed_${movieId}`, 'true');
    
    if (navigator.onLine) {
        fetch('/api/mark-completed.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ movieId: movieId })
        }).catch(error => {
            console.error('Failed to mark as completed:', error);
        });
    }
}

function getMovieIdFromUrl() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id');
}

function formatTime(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = Math.floor(seconds % 60);
    
    if (hours > 0) {
        return `${hours}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    } else {
        return `${minutes}:${secs.toString().padStart(2, '0')}`;
    }
}

function showPlayerError(message) {
    const playerWrapper = document.getElementById('playerWrapper');
    if (!playerWrapper) return;
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'player-error';
    errorDiv.innerHTML = `
        <div class="error-content">
            <p>${message}</p>
            <button onclick="location.reload()">Retry</button>
        </div>
    `;
    
    playerWrapper.appendChild(errorDiv);
}

function handleServerChange(serverId) {
    const currentTime = getCurrentPlaybackTime();
    
    if (currentTime > 0) {
        sessionStorage.setItem('playback_time', currentTime);
    }
    
    changeServer(serverId);
}

function getCurrentPlaybackTime() {
    const video = document.querySelector('video');
    return video ? video.currentTime : 0;
}

window.addEventListener('beforeunload', () => {
    const player = document.querySelector('video');
    if (player && !player.paused) {
        saveWatchProgress(player.currentTime, player.duration);
    }
});
