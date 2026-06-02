<div class="sidebar">
    <div class="logo">
        <img src="http://localhost/myProject/images/logo1.png" alt="Logo">
        <h4>Numismatic Encyclopedia</h4>
    </div>
    
    <script>window.userLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;</script>
    <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="about.php">About Eternal</a></li>
        <li><a href="coins_all.php">All Coins</a></li>
        <li><a href="gallery.php">Gallery</a></li>
        <li><a href="favorites.php">Saved Favorites</a></li>
        <li><a href="research.php">Latest Research</a></li>
        <li><a href="sources.php">📚 Sources & Authenticity</a></li>
        <li><a href="contact.php">Contact US</a></li>
    </ul>
    <div class="sidebar-footer">
        <?php if (isset($_SESSION['user'])): ?>
            <a href="logout.php" class="logout-btn">Logout</a>
        <?php else: ?>
            <a href="login.php" class="login-btn">Login</a>
        <?php endif; ?>
    </div>
</div>