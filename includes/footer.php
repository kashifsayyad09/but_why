
</div><!-- /.main-content-wrapper -->

<!-- ====== FOOTER ====== -->
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="<?= APP_URL ?>/index.php" class="footer-logo">
                    <i class="fas fa-bolt"></i> Tech<strong>Solver</strong>
                </a>
                <p>A community platform where tech professionals share problems they've solved — so others don't have to start from scratch.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-github"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-linkedin"></i></a>
                    <a href="#"><i class="fab fa-discord"></i></a>
                </div>
            </div>
            <div class="footer-links">
                <h4>Categories</h4>
                <?php if (isset($categories)): ?>
                    <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                        <a href="<?= APP_URL ?>/category.php?slug=<?= $cat['slug'] ?>">
                            <i class="fas fa-<?= $cat['icon'] ?>"></i> <?= sanitize($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="footer-links">
                <h4>Platform</h4>
                <a href="<?= APP_URL ?>/index.php">Home</a>
                <a href="<?= APP_URL ?>/search.php">Search</a>
                <a href="<?= APP_URL ?>/post-problem.php">Share Solution</a>
                <a href="<?= APP_URL ?>/leaderboard.php">Leaderboard</a>
                <a href="<?= APP_URL ?>/about.php">About</a>
            </div>
            <div class="footer-links">
                <h4>Account</h4>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= APP_URL ?>/profile.php?u=<?= $_SESSION['user_name'] ?>">Profile</a>
                    <a href="<?= APP_URL ?>/my-posts.php">My Posts</a>
                    <a href="<?= APP_URL ?>/settings.php">Settings</a>
                    <a href="<?= APP_URL ?>/logout.php">Logout</a>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/login.php">Login</a>
                    <a href="<?= APP_URL ?>/register.php">Sign Up</a>
                <?php endif; ?>
                <a href="<?= APP_URL ?>/privacy.php">Privacy Policy</a>
                <a href="<?= APP_URL ?>/terms.php">Terms of Service</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> TechSolver. Built for the tech community.</p>
            <p class="footer-tagline">Share Problems. Share Solutions. Build Together.</p>
        </div>
    </div>
</footer>

<!-- Toast Notification -->
<div class="toast-container" id="toastContainer"></div>

<!-- Scripts -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<?= isset($extraJS) ? $extraJS : '' ?>
</body>
</html>
