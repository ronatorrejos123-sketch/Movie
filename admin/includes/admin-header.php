<header class="admin-header">
    <div class="header-left">
        <button class="sidebar-toggle-btn" onclick="toggleSidebar()">☰</button>
        <div class="breadcrumb">
            <?php
            $path = $_SERVER['REQUEST_URI'];
            $segments = explode('/', trim($path, '/'));
            $breadcrumbs = [];
            $currentPath = '';
            
            foreach ($segments as $segment) {
                if (empty($segment) || $segment === 'admin') continue;
                $currentPath .= '/' . $segment;
                $breadcrumbs[] = [
                    'title' => ucfirst(str_replace(['.php', '-', '_'], ['', ' ', ' '], $segment)),
                    'path' => $currentPath
                ];
            }
            
            echo '<a href="/admin/">Admin</a>';
            foreach ($breadcrumbs as $crumb) {
                echo ' / <a href="' . htmlspecialchars($crumb['path']) . '">' . 
                     htmlspecialchars($crumb['title']) . '</a>';
            }
            ?>
        </div>
    </div>
    
    <div class="header-right">
        <button class="header-btn" onclick="clearCache()" title="Clear Cache">
            💾 Clear Cache
        </button>
        <a href="/" class="header-btn" target="_blank" title="View Site">
            🏠 View Site
        </a>
        <div class="admin-user-menu">
            <span class="admin-username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="/logout.php" class="header-btn">Logout</a>
        </div>
    </div>
</header>
