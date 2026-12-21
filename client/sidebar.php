
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar">

    <div class="dashboard-logo">
        <span>W</span> WorkBridge
    </div>

    <nav class="sidebar-menu">
        

        <a href="/workbridge/client/dashboard.php"
           class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            ⌂ Dashboard
        </a>

        <a href="/workbridge/client/post-project.php"
           class="<?= $currentPage === 'post-project.php' ? 'active' : '' ?>">
            ＋ Post a Project
        </a>

        <a href="/workbridge/shared/my-projects.php"
           class="<?= $currentPage === 'my-projects.php' ? 'active' : '' ?>">
            ▣ My Projects
        </a>

        <a href="/workbridge/client/bids-received.php"
           class="<?= $currentPage === 'bids-received.php' ? 'active' : '' ?>">
            ♧ Bids Received
        </a>
        <a href="/workbridge/messages/inbox.php"
   class="<?= $currentPage === 'inbox.php' ? 'active' : '' ?>">
    💬 Messages
</a>

        <a href="/workbridge/client/approve-completion.php"
   class="<?= $currentPage === 'approve-completion.php' ? 'active' : '' ?>">
    ✓ Completion Requests
</a>

<a href="/workbridge/client/give-review.php"
   class="<?= $currentPage === 'give-review.php' ? 'active' : '' ?>">
    ★ Give Reviews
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
