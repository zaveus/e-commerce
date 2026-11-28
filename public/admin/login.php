<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$_SESSION['login_csrf_token'] ??= bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | Books On The Go!</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="cart-page">

    <header class="cart-header">
        <h1>Books On The Go!</h1>
        <a href="../index.php">Back to Store</a>
    </header>

    <main class="admin-login-wrapper">

        <div class="checkout-details">

            <h2>Administrator Login</h2>

            <?php if (isset($_GET['error'])): ?>
                <p class="checkout-error">
                    Invalid username or password.
                </p>
            <?php endif; ?>

            <form class="admin-login-form"
                  action="../api/login.php"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['login_csrf_token']) ?>">

                <label for="username">Username</label>

                <input type="text"
                       id="username"
                       name="username"
                       autocomplete="username"
                       required>

                <label for="password">Password</label>

                <input type="password"
                       id="password"
                       name="password"
                       autocomplete="current-password"
                       required>

                <button type="submit" class="checkout-button">
                    Login
                </button>

            </form>

        </div>

    </main>

</body>
</html>
