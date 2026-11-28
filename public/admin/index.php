<?php

$baseDir = dirname(__DIR__, 2);
require_once "$baseDir/php/auth.php";

requireAdmin();

require_once "$baseDir/php/dbConnect.php";

$_SESSION['logout_csrf_token'] ??= bin2hex(random_bytes(32));
$_SESSION['product_csrf_token'] ??= bin2hex(random_bytes(32));

$stmt = $dbConnect->query(
    "SELECT * FROM books ORDER BY id"
);

$books = $stmt->fetchAll();
// Retrieve feedback message
$productMessage = $_SESSION['product_message'] ?? '';
unset($_SESSION['product_message']);

// Identify the book being edited
$editBook = null;

$editId = filter_var(
    $_GET['edit'] ?? '',
    FILTER_VALIDATE_INT
);

foreach ($books as $book) {
    if ((int) $book['id'] === $editId) {
        $editBook = $book;
        break;
    }
}

$isEditing = $editBook !== null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Books On The Go!</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="cart-page">

    <header class="cart-header">
        <h1>Books On The Go! | Admin</h1>

        <form action="logout.php" method="POST">
            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['logout_csrf_token']) ?>">

            <button type="submit" class="logout-button">
                Logout
            </button>
        </form>
    </header>

    <main class="cart-wrapper">

        <h1>Administrator Dashboard</h1>

        <p>
            Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?>!
        </p>


        <div class="admin-products">

            <div class="admin-section-header">
                <h2>Product Management</h2>
                <a href="index.php#book-form" class="admin-button">
                    Add Book
                </a>
            </div>
            
<?php if ($productMessage !== ''): ?>
    <p class="product-message">
        <?= htmlspecialchars($productMessage) ?>
    </p>
<?php endif; ?>

<form id="book-form"
      class="book-form"
      action="../api/products.php"
      method="POST">

    <h2><?= $isEditing ? 'Edit Book' : 'Add New Book' ?></h2>

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['product_csrf_token']) ?>">

    <input type="hidden"
           name="action"
           value="<?= $isEditing ? 'edit' : 'add' ?>">

    <?php if ($isEditing): ?>
        <input type="hidden"
               name="book_id"
               value="<?= $editBook['id'] ?>">
    <?php endif; ?>

    <div class="book-form-grid">

        <label>
            Book Name
            <input type="text" name="name"
                   value="<?= htmlspecialchars($editBook['name'] ?? '') ?>"
                   required>
        </label>

        <label>
            Author
            <input type="text" name="author"
                   value="<?= htmlspecialchars($editBook['author'] ?? '') ?>"
                   required>
        </label>

        <label>
            ISBN
            <input type="text" name="isbn" maxlength="13"
                   value="<?= htmlspecialchars($editBook['isbn'] ?? '') ?>">
        </label>

        <label>
            Publication Year
            <input type="number" name="year_published"
                   min="1" max="9999"
                   value="<?= htmlspecialchars((string) ($editBook['year_published'] ?? '')) ?>">
        </label>

        <label>
            Genre
            <input type="text" name="genre"
                   value="<?= htmlspecialchars($editBook['genre'] ?? '') ?>">
        </label>

        <label>
            Price ($)
            <input type="number" name="price"
                   min="0" step="0.01"
                   value="<?= htmlspecialchars((string) ($editBook['price'] ?? '')) ?>"
                   required>
        </label>

        <label>
            Stock
            <input type="number" name="stock"
                   min="0" step="1"
                   value="<?= htmlspecialchars((string) ($editBook['stock'] ?? 0)) ?>"
                   required>
        </label>

        <label>
            Image URL
            <input type="url" name="image_url"
                   value="<?= htmlspecialchars($editBook['image_url'] ?? '') ?>">
        </label>

    </div>

    <label>
        Description
        <textarea name="description" rows="4"><?= htmlspecialchars($editBook['description'] ?? '') ?></textarea>
    </label>

    <label class="featured-checkbox">
        <input type="checkbox"
               name="is_featured"
               value="1"
               <?= !empty($editBook['is_featured']) ? 'checked' : '' ?>>

        Featured Book
    </label>

    <div class="book-form-actions">

        <button type="submit" class="admin-button">
            <?= $isEditing ? 'Save Changes' : 'Add Book' ?>
        </button>

        <?php if ($isEditing): ?>
            <a href="index.php" class="edit-button">Cancel</a>
        <?php endif; ?>

    </div>

</form>

            <table class="inventory-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cover</th>
                        <th>Book Name</th>
                        <th>Author</th>
                        <th>Genre</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Featured</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($books as $book): ?>

                        <tr>
                            <td><?= $book['id'] ?></td>

                            <td>
                                <img
                                    src="<?= htmlspecialchars($book['image_url'] ?? '') ?>"
                                    alt="Book Cover">
                            </td>

                            <td><?= htmlspecialchars($book['name']) ?></td>

                            <td><?= htmlspecialchars($book['author']) ?></td>

                            <td><?= htmlspecialchars($book['genre'] ?? '') ?></td>

                            <td>$<?= number_format($book['price'], 2) ?></td>

                            <td><?= $book['stock'] ?></td>

                            <td>
                                <?= $book['is_featured'] ? 'Yes' : 'No' ?>
                            </td>

                            <td>
                                <span class="<?= $book['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                    <?= $book['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>


                        <td class="admin-actions">

                            <a href="?edit=<?= $book['id'] ?>#book-form"
                            class="edit-button">
                                Edit
                            </a>

                            <form action="../api/products.php" method="POST">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['product_csrf_token']) ?>">

                                <input type="hidden"
                                    name="book_id"
                                    value="<?= $book['id'] ?>">

                                <input type="hidden"
                                    name="action"
                                    value="<?= $book['is_active'] ? 'remove' : 'restore' ?>">

                                <button type="submit" class="remove-button">
                                    <?= $book['is_active'] ? 'Remove' : 'Restore' ?>
                                </button>

                            </form>

                        </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


    </main>

</body>
</html>
