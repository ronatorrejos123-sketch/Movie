<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <a href="/admin/" class="sidebar-logo">
            <h2><?php echo SITE_NAME; ?></h2>
            <span>Admin Panel</span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <a href="/admin/" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-text">Dashboard</span>
        </a>
        
        <div class="nav-group">
            <div class="nav-group-title">Content</div>
            <a href="/admin/movies/" class="nav-item">
                <span class="nav-icon">🎬</span>
                <span class="nav-text">Movies</span>
            </a>
            <a href="/admin/movies/add.php" class="nav-item">
                <span class="nav-icon">➕</span>
                <span class="nav-text">Add Movie</span>
            </a>
            <a href="/admin/import/" class="nav-item">
                <span class="nav-icon">📥</span>
                <span class="nav-text">Import from TMDB</span>
            </a>
        </div>
        
        <div class="nav-group">
            <div class="nav-group-title">Settings</div>
            <a href="/admin/servers/" class="nav-item">
                <span class="nav-icon">🌐</span>
                <span class="nav-text">Streaming Servers</span>
            </a>
            <a href="/admin/users/" class="nav-item">
                <span class="nav-icon">👥</span>
                <span class="nav-text">Users</span>
            </a>
            <a href="/admin/cache/" class="nav-item">
                <span class="nav-icon">💾</span>
                <span class="nav-text">Cache Management</span>
            </a>
            <a href="/admin/logs/" class="nav-item">
                <span class="nav-icon">📝</span>
                <span class="nav-text">Activity Logs</span>
            </a>
        </div>
        
        <div class="nav-group">
            <div class="nav-group-title">System</div>
            <a href="/admin/settings/" class="nav-item">
                <span class="nav-icon">⚙️</span>
                <span class="nav-text">Settings</span>
            </a>
            <a href="/" class="nav-item" target="_blank">
                <span class="nav-icon">🏠</span>
                <span class="nav-text">View Site</span>
            </a>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">👤</div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        <a href="/logout.php" class="btn btn-sm btn-secondary">Logout</a>
    </div>
</aside>

<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <span></span>
    <span></span>
    <span></span>
</button>
