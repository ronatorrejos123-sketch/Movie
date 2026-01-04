<header class="site-header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <a href="/">
                    <h1><?php echo SITE_NAME; ?></h1>
                </a>
            </div>
            
            <nav class="main-nav">
                <ul>
                    <li><a href="/">Home</a></li>
                    <li><a href="/browse.php">Browse</a></li>
                    <li><a href="/trending.php">Trending</a></li>
                    <?php if (isAdmin()): ?>
                    <li><a href="/admin/">Admin</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <div class="header-actions">
                <form action="/" method="GET" class="search-form">
                    <input type="text" 
                           name="search" 
                           placeholder="Search movies..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                           class="search-input">
                    <button type="submit" class="search-btn">🔍</button>
                </form>
                
                <?php if (isLoggedIn()): ?>
                <div class="user-menu">
                    <button class="user-btn" onclick="toggleUserMenu()">
                        👤 <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="/profile.php">Profile</a>
                        <a href="/history.php">Watch History</a>
                        <a href="/logout.php">Logout</a>
                    </div>
                </div>
                <?php else: ?>
                <a href="/login.php" class="btn btn-primary">Login</a>
                <?php endif; ?>
                
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
            </div>
        </div>
    </div>
    
    <div class="mobile-menu" id="mobileMenu">
        <nav>
            <ul>
                <li><a href="/">Home</a></li>
                <li><a href="/browse.php">Browse</a></li>
                <li><a href="/trending.php">Trending</a></li>
                <?php if (isAdmin()): ?>
                <li><a href="/admin/">Admin</a></li>
                <?php endif; ?>
                <?php if (isLoggedIn()): ?>
                <li><a href="/profile.php">Profile</a></li>
                <li><a href="/history.php">Watch History</a></li>
                <li><a href="/logout.php">Logout</a></li>
                <?php else: ?>
                <li><a href="/login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
