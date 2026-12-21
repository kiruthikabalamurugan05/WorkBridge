
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar">

    <div class="dashboard-logo">
        <span>W</span> WorkBridge
    </div>

    <nav class="sidebar-menu">

        <a href="/workbridge/freelancer/dashboard.php"
           class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            ⌂ Dashboard
        </a>

        <a href="/workbridge/freelancer/explore-projects.php"
           class="<?= $currentPage === 'explore-projects.php' ? 'active' : '' ?>">
            ⌕ Explore Projects
        </a>

        <a href="/workbridge/freelancer/my-bids.php"
           class="<?= $currentPage === 'my-bids.php' ? 'active' : '' ?>">
            ▤ My Bids
        </a>

        <a href="/workbridge/messages/inbox.php"
   class="<?= $currentPage === 'inbox.php' ? 'active' : '' ?>">
    💬 Messages
</a>

        <a href="/workbridge/shared/my-projects.php"
           class="<?= $currentPage === 'my-projects.php' ? 'active' : '' ?>">
            ▣ My Projects
        </a>

        <a href="/workbridge/shared/profile.php"
           class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
            ♙ Profile
        </a>

        <a href="/workbridge/shared/settings.php"
           class="<?= $currentPage === 'settings.php' ? 'active' : '' ?>">
            ⚙ Settings
        </a>

        <a href="/workbridge/auth/logout.php">
            ↪ Logout
        </a>

    </nav>

</aside>
