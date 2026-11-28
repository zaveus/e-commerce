<?php

$baseDir = dirname(__DIR__, 2);

require_once "$baseDir/php/auth.php";

requireAdmin();

require_once "$baseDir/php/dbConnect.php";

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !isset($_SESSION['product_csrf_token']) ||
    !hash_equals($_SESSION['product_csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid security token.");
}

// Retrieve requested operation
$action = $_POST['action'] ?? '';

$bookId = filter_var(
    $_POST['book_id'] ?? '',
    FILTER_VALIDATE_INT
);

// Redirect back to dashboard with a message
function finishRequest($message) {
    $_SESSION['product_message'] = $message;

    header("Location: ../admin/index.php", true, 303);
    exit;
}

if (!in_array($action, ['add', 'edit', 'remove', 'restore'], true)) {
    finishRequest("Invalid product operation.");
}

if ($action !== 'add' && (!$bookId || $bookId < 1)) {
    finishRequest("Invalid book ID.");
}

try {

    // Add or edit a book
    if ($action === 'add' || $action === 'edit') {

        $fields = [
            'name', 'author', 'isbn', 'year_published',
            'genre', 'price', 'stock', 'description',
            'image_url'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                finishRequest("Invalid product information.");
            }

            $data[$field] = trim($value);
        }

        // Validate required information
        if (
            $data['name'] === '' ||
            $data['author'] === '' ||
            strlen($data['name']) > 255 ||
            strlen($data['author']) > 255 ||
            strlen($data['genre']) > 100 ||
            strlen($data['isbn']) > 13
        ) {
            finishRequest("Invalid book information.");
        }

        // Validate price
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['price'])) {
            finishRequest("Invalid price.");
        }

        // Validate stock
        $stock = filter_var(
            $data['stock'],
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($stock === false) {
            finishRequest("Invalid stock quantity.");
        }

        $data['stock'] = $stock;

        // Validate publication year
        if ($data['year_published'] !== '') {
            $year = filter_var(
                $data['year_published'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 9999
                    ]
                ]
            );

            if ($year === false) {
                finishRequest("Invalid publication year.");
            }
        }

        // Validate image URL
        if (
            $data['image_url'] !== '' &&
            (
                !filter_var($data['image_url'], FILTER_VALIDATE_URL) ||
                !in_array(
                    parse_url($data['image_url'], PHP_URL_SCHEME),
                    ['http', 'https'],
                    true
                )
            )
        ) {
            finishRequest("Invalid image URL.");
        }

        // Convert optional empty fields to NULL
        foreach (['isbn', 'year_published'] as $field) {
            if ($data[$field] === '') {
                $data[$field] = null;
            }
        }

        $data['is_featured'] =
            ($_POST['is_featured'] ?? '') === '1'
            ? 'true' : 'false';

        // CREATE
        if ($action === 'add') {

            $stmt = $dbConnect->prepare(
                "INSERT INTO books (
                    name, author, isbn, year_published,
                    genre, price, stock, description,
                    image_url, is_featured
                )
                VALUES (
                    :name, :author, :isbn, :year_published,
                    :genre, :price, :stock, :description,
                    :image_url, :is_featured
                )"
            );

            $stmt->execute($data);

            finishRequest("Book added successfully.");
        }

        // UPDATE
        if ($action === 'edit') {

            $stmt = $dbConnect->prepare(
                "UPDATE books SET
                    name = :name,
                    author = :author,
                    isbn = :isbn,
                    year_published = :year_published,
                    genre = :genre,
                    price = :price,
                    stock = :stock,
                    description = :description,
                    image_url = :image_url,
                    is_featured = :is_featured
                WHERE id = :id"
            );

            $data['id'] = $bookId;

            $stmt->execute($data);

            finishRequest(
                $stmt->rowCount() > 0
                ? "Book updated successfully."
                : "Book not found."
            );
        }
    }

    // REMOVE or RESTORE
    if ($action === 'remove' || $action === 'restore') {

        $isActive = $action === 'restore' ? 'true' : 'false';

        $stmt = $dbConnect->prepare(
            "UPDATE books
             SET is_active = :is_active
             WHERE id = :id"
        );

        $stmt->execute([
            'is_active' => $isActive,
            'id' => $bookId
        ]);

        if ($stmt->rowCount() === 0) {
            finishRequest("Book not found.");
        }

        finishRequest(
            $action === 'remove'
            ? "Book removed successfully."
            : "Book restored successfully."
        );
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === '23505') {
        finishRequest("A book with that ISBN already exists.");
    }

    finishRequest("Unable to complete product operation.");
}
