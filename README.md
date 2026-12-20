# Books On The Go!

A full-stack bookstore built with PHP 8.3, PostgreSQL, and vanilla JavaScript. Shoppers can search by title or author, filter by genre and availability, and place an order without creating an account. Administrators can update prices and stock, feature books, and remove or restore listings.

Checkout records orders and updates inventory. It does not collect payment details or charge customers.

## What happens when two shoppers want the last copy?

Adding a book to a cart does not reserve it. The cart lives in a PHP session, and PostgreSQL keeps track of available stock.

1. At checkout, the [order handler](public/api/orders.php) starts a transaction and locks each requested book with `SELECT ... FOR UPDATE`.
2. It checks availability and calculates the total from current database prices, using integer cents for the subtotal and tax.
3. It saves the order and its line items, deducts stock, and commits the changes together. If any book is unavailable, the entire transaction rolls back.
4. After the commit, the app clears the cart and attempts to [email the store administrator](php/sendEmail.php) through Resend. A failed notification leaves the confirmed order intact.

If two shoppers try to buy the last copy, the second checkout waits for the first transaction to finish. Once the first purchase commits, the second checkout sees zero stock and returns HTTP `409 Conflict`.

## Run locally

You need Docker with Docker Compose, Git, and a Bash-compatible shell. The repository’s [Compose file](compose.yaml) starts only the web server. The steps below add a separate PostgreSQL container on the same Docker network.

### 1. Clone and configure

Run these commands from the same terminal. They create a local database password and save it in the Git-ignored `.env.local` file.

```bash
git clone https://github.com/zaveus/e-commerce.git
cd e-commerce
db_password=$(docker run --rm php:8.3-cli php -r 'echo bin2hex(random_bytes(24));')
cat > .env.local <<EOF
APP_ENV=local
DB_HOST=books-db
DB_PORT=5432
DB_NAME=bookstore
DB_USER=bookstore
DB_PASSWORD=$db_password
EOF
```

### 2. Start the app and load the sample catalog

```bash
docker compose -p books up -d --build
docker run -d --name books-db --network books_default \
  -e POSTGRES_USER=bookstore -e POSTGRES_DB=bookstore \
  -e POSTGRES_PASSWORD="$db_password" \
  -v books-data:/var/lib/postgresql/data postgres:16
unset db_password
```

Wait until `docker logs books-db` reports that PostgreSQL is ready for connections. Run the following commands once on a fresh database.

```bash
docker exec -i books-db psql -v ON_ERROR_STOP=1 -U bookstore -d bookstore < database/schema.sql
docker exec -i books-db psql -v ON_ERROR_STOP=1 -U bookstore -d bookstore < database/seed.sql
```

Open [localhost:8080](http://localhost:8080). Search for *The Hobbit*, add a copy to the cart, and check out with a test address such as `reader@example.com`. The [seed script](database/seed.sql) includes five books.

### 3. Create a local administrator (optional)

The seed script creates no administrator accounts. This command generates a random password, prints it once, and stores its hash in PostgreSQL.

```bash
docker compose -p books exec -T web php -r '
require "/var/www/html/php/dbConnect.php";
$password = bin2hex(random_bytes(16));
$stmt = $dbConnect->prepare("INSERT INTO accounts (username, email, password_hash) VALUES (?, ?, ?)");
$stmt->execute(["admin", "admin@example.com", password_hash($password, PASSWORD_DEFAULT)]);
echo "Local admin password: ", $password, PHP_EOL;
'
```

Sign in at [Admin login](http://localhost:8080/admin/login.php) with username `admin` and the generated password. The [login handler](public/api/login.php) verifies the password hash and regenerates the session ID. [Inventory changes](public/api/products.php) require an administrator session and a CSRF token.

### 4. Try the last-copy scenario

Set a book’s stock to **1** in the dashboard. Open the store in two separate browser sessions, such as a regular window and a private window. Add the same book to both carts and open both checkout pages before submitting either order.

Submit both orders. Expect one confirmation, one stock error, and zero copies remaining. To inspect the saved orders, run

```bash
docker exec books-db psql -U bookstore -d bookstore \
  -c 'SELECT id, total, status FROM orders ORDER BY id DESC LIMIT 5;'
```

## Optional email notifications

Add these settings to `.env.local` to enable real order notifications. Recreate the web container with `docker compose -p books up -d --force-recreate` after changing them.

| Variable | Purpose |
| --- | --- |
| `RESEND_API_KEY` | API key for Resend |
| `EMAIL_FROM` | Sender address authorized in Resend |
| `ADMIN_EMAIL` | Store inbox that receives order summaries |

## Stop and restart

To stop the local environment while keeping the database, run

```bash
docker compose -p books stop
docker stop books-db
```

To resume without reloading the sample data, run

```bash
docker start books-db
docker compose -p books start
```
