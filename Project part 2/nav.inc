<?php /* nav.inc | Bui The Vinh | Shared primary navigation bar with aria-current and manager links */ ?>
            <nav class="site-nav" aria-label="Main navigation">
                <ul class="site-nav__list">
                    <li><a href="index.php"<?php echo function_exists('nav_current') ? nav_current('home') : ''; ?>>Home</a></li>
                    <li><a href="jobs.php"<?php echo function_exists('nav_current') ? nav_current('jobs') : ''; ?>>Jobs</a></li>
                    <li><a href="apply.php"<?php echo function_exists('nav_current') ? nav_current('apply') : ''; ?>>Apply</a></li>
                    <li><a href="about.php"<?php echo function_exists('nav_current') ? nav_current('about') : ''; ?>>About</a></li>
<?php if (function_exists('is_logged_in') && is_logged_in()): ?>
                    <li><a href="manage.php"<?php echo function_exists('nav_current') ? nav_current('manage') : ''; ?>>Manage</a></li>
                    <li><a href="logout.php">Logout</a></li>
<?php endif; ?>
                </ul>
            </nav>
