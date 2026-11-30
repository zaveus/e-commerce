<?php
    require_once dirname(__DIR__) . '/php/session.php';

    $_SESSION['cart_csrf_token'] ??= bin2hex(random_bytes(32));

    $baseDir = dirname(__DIR__);
    require_once "$baseDir/php/dbConnect.php";

    $_SESSION['cart'] ??= [];
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['cart_csrf_token']) ?>">
        <title>Books On The Go! E-Commerce Platform</title>
        <link rel="stylesheet" href="style.css">
    </head>

    <body class="store-page">
        <header>
            <h1>Books On The Go!</h1>

            <a href="cart.php">
                Shopping Cart
                (<span id="cart-count"><?= array_sum($_SESSION['cart']) ?></span>)
            </a>
        </header>
        <section class="store-introduction">
            <h2>Your Next Chapter Starts Here.</h2>
            <p>
                Discover timeless classics and explore your next favorite book.
            </p>
            <a href="#all-items">Browse Collection</a>
        </section>
        <div id="featured-items">
            <?php require_once 'featuredItems.php'; ?>
        </div>

        <div id="all-items">
            <?php require_once 'allItems.php'; ?>
        </div>

        <script src="js/cart.js"></script>
    </body>
    <footer class="store-footer">
        <p>&copy; 2026 Books On The Go!</p>
        <a href="admin/login.php">Administrator Login</a>
    </footer>
</html>