<?php

// Retrieve search and filter parameters
$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$sort = $_GET['sort'] ?? 'default';
$availability = $_GET['availability'] ?? 'all';

// Validate parameter types
$search = is_string($search) ? trim($search) : '';
$genre = is_string($genre) ? $genre : '';
$sort = is_string($sort) ? $sort : 'default';
$availability = is_string($availability) ? $availability : 'all';

// Available sorting options
$sortOptions = [
    'default' => 'id ASC',
    'name_asc' => 'name ASC',
    'name_desc' => 'name DESC',
    'price_asc' => 'price ASC',
    'price_desc' => 'price DESC',
    'year_desc' => 'year_published DESC NULLS LAST'
];

$orderBy = $sortOptions[$sort] ?? $sortOptions['default'];

// Base query conditions
$conditions = ["is_active = TRUE"];
$params = [];

// Search by name or author
if ($search !== '') {
    $conditions[] = "(name ILIKE :name OR author ILIKE :author)";

    $params['name'] = "%$search%";
    $params['author'] = "%$search%";
}

// Filter by genre
if ($genre !== '') {
    $conditions[] = "genre = :genre";
    $params['genre'] = $genre;
}

// Filter by stock availability
if ($availability === 'in_stock') {
    $conditions[] = "stock > 0";
} elseif ($availability === 'out_of_stock') {
    $conditions[] = "stock = 0";
}

// Construct final SQL query
$where = implode(" AND ", $conditions);

$stmt = $dbConnect->prepare(
    "SELECT * FROM books
     WHERE $where
     ORDER BY $orderBy, id ASC"
);

$stmt->execute($params);

$books = $stmt->fetchAll();

// Retrieve available genres
$genreStmt = $dbConnect->query(
    "SELECT DISTINCT genre
     FROM books
     WHERE is_active = TRUE
     AND genre IS NOT NULL
     AND genre != ''
     ORDER BY genre"
);

$genres = $genreStmt->fetchAll(PDO::FETCH_COLUMN);

?>


<section class="all-item">
    <h2>All books</h2>

    <form class="catalog-filters" action="index.php" method="GET">

        <label>
            Search Books

            <input type="text"
                name="search"
                placeholder="Search title or author..."
                value="<?= htmlspecialchars($search) ?>">
        </label>

        <label>
            Genre

            <select name="genre">

                <option value="">All Genres</option>

                <?php foreach ($genres as $item): ?>

                    <option value="<?= htmlspecialchars($item) ?>"
                        <?= $genre === $item ? 'selected' : '' ?>>

                        <?= htmlspecialchars($item) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Availability

            <select name="availability">

                <option value="all"
                    <?= $availability === 'all' ? 'selected' : '' ?>>
                    All Books
                </option>

                <option value="in_stock"
                    <?= $availability === 'in_stock' ? 'selected' : '' ?>>
                    In Stock
                </option>

                <option value="out_of_stock"
                    <?= $availability === 'out_of_stock' ? 'selected' : '' ?>>
                    Out of Stock
                </option>

            </select>
        </label>

        <label>
            Sort By

            <select name="sort">

                <?php
                $sortLabels = [
                    'default' => 'Default',
                    'name_asc' => 'Name: A-Z',
                    'name_desc' => 'Name: Z-A',
                    'price_asc' => 'Price: Low to High',
                    'price_desc' => 'Price: High to Low',
                    'year_desc' => 'Newest Publication'
                ];
                ?>

                <?php foreach ($sortLabels as $value => $label): ?>

                    <option value="<?= $value ?>"
                        <?= $sort === $value ? 'selected' : '' ?>>

                        <?= $label ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </label>

        <button type="submit" class="admin-button">
            Apply
        </button>

        <a href="index.php" class="edit-button">
            Reset
        </a>

    </form>

    <p class="catalog-results">
        <?= count($books) ?> book(s) found
    </p>

    <?php if (empty($books)): ?>
        <p>No books match your search.</p>
    <?php endif; ?>

    <div class="books-container">
        <?php foreach ($books as $book): ?>
            <div class="book-card">
                <img src="<?= htmlspecialchars($book['image_url'] ?? '') ?>" alt="<?= htmlspecialchars($book['name']) ?>" width="150"/>
                <h3><?= htmlspecialchars($book['name']) ?></h3>
                <p><?= htmlspecialchars($book['author']) ?></p>
                <p>$<?= number_format($book['price'], 2) ?></p>
                <p>Stock: <?= $book['stock'] ?></p>
                <p class="book-description">
                    <?= htmlspecialchars($book['description'] ?? '') ?>
                </p>
                    <button
                        onclick="updateCart(<?= (int)$book['id'] ?>, 'add')"
                        <?= (int)$book['stock'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= (int)$book['stock'] <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
                    </button>
            </div>
        <?php endforeach; ?>
    </div>
</section>