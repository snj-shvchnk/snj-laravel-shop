# Snj Laravel Shop

> A Laravel starter box for building an e-commerce catalog — web UI, REST API, service layer, queues, and SQLite out of the box.

Use it as a foundation: add auth, cart, checkout, payments, or swap SQLite for PostgreSQL when you outgrow the demo stack.

## What's inside

- **Web catalog** — categories, products, modals for create/edit, active/inactive filter
- **REST API** — `/api/categories`, `/api/products` (CRUD + pagination)
- **Service layer** — `CatalogService`, `CategoryService`, `ProductService`
- **Validation** — Form Requests, API Resources
- **Background jobs** — database queue, `ReindexProductJob` with `afterCommit()`
- **Tests** — Pest feature tests, GitHub Actions CI

## Requirements

- PHP 8.3+
- [Composer](https://getcomposer.org/)
- [Node.js](https://nodejs.org/) 20+ (for Vite / Tailwind)
- [Laravel Herd](https://herd.laravel.com/) (recommended on macOS/Windows) **or** `php artisan serve`

## Quick start

```bash
composer install
cp .env.example .env          # copy .env.example .env on Windows
php artisan key:generate

# SQLite
touch database/database.sqlite   # New-Item database/database.sqlite on Windows
php artisan migrate

npm install
npm run build
```

### Environment

```env
APP_NAME="Snj Laravel Shop"
APP_URL=http://snj-laravel-shop.test

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

QUEUE_CONNECTION=database
```

## Run with Laravel Herd

1. Clone the repo into a folder Herd watches (e.g. `~/Herd/snj-laravel-shop` on macOS, `C:\Users\you\Herd\snj-laravel-shop` on Windows).
2. Herd auto-detects the site — open the `.test` URL from the Herd menu.
3. Run migrations and build assets (see Quick start above).
4. Start the queue worker in a separate terminal:

```bash
php artisan queue:work
```

### Seed sample data (Ukrainian product names)

```powershell
# Windows
.\seed-api.ps1
```

```bash
# macOS / Linux / Git Bash
chmod +x seed-api.sh && ./seed-api.sh
```

Scripts read `APP_URL` from `.env` unless you pass a custom base URL.

## Debug with Xdebug + VS Code / Cursor

Herd ships with Xdebug DLLs; you enable them once in `php.ini`.

### 1. Enable Xdebug in Herd

Open Herd → **Open Configuration Files** → `php84/php.ini` (match your PHP version).

Add at the end:

```ini
zend_extension=C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\xdebug\xdebug-8.4.dll
xdebug.mode=debug
xdebug.start_with_request=trigger
xdebug.client_host=127.0.0.1
xdebug.client_port=9003
xdebug.connect_timeout_ms=200
```

On macOS, use the `.so` path from [Herd Xdebug docs](https://herd.laravel.com/docs/debugging/xdebug).

Then restart:

```bash
herd restart
php -m | grep xdebug    # should print "xdebug"
```

> Use `start_with_request=trigger` so the site stays fast when the debugger is off. Turn on the **Xdebug helper** browser extension (or add `?XDEBUG_TRIGGER=1`) only while debugging.

### 2. VS Code / Cursor

Install the **PHP Debug** extension (Xdebug).

The repo includes `.vscode/launch.json`:

1. Set a breakpoint (e.g. `CatalogController::updateProduct` for web form, or `Api\ProductController` for API).
2. **Run and Debug** → **Listen for Xdebug** → **F5**.
3. Trigger a request (browser with Xdebug extension ON, or API client).
4. Execution stops on the breakpoint.

| You test via… | Put breakpoint in… |
|---|---|
| Browser `/` | `App\Http\Controllers\CatalogController` |
| `POST /api/products` | `App\Http\Controllers\Api\ProductController` |

**Web form edits** hit `CatalogController`, not the API controllers.

## REST API

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/categories` | List categories |
| POST | `/api/categories` | Create category |
| DELETE | `/api/categories/{id}` | Delete category (+ products) |
| GET | `/api/products` | Paginated products (`?search=&category_id=&active=`) |
| POST | `/api/products` | Create product |
| GET | `/api/products/{id}` | Show product |
| PUT | `/api/products/{id}` | Update product |
| DELETE | `/api/products/{id}` | Delete product |

Example:

```bash
curl -s http://snj-laravel-shop.test/api/products \
  -H "Accept: application/json"
```

## Tests

```bash
php artisan test
```

CI runs the same suite on push (`.github/workflows/tests.yml`).

## Project structure

```
app/
  Http/Controllers/     # thin controllers
  Http/Controllers/Api/
  Services/             # CatalogService, CategoryService, ProductService
  Jobs/ReindexProductJob.php
resources/views/catalog/
routes/web.php          # web catalog
routes/api.php          # REST API
```

## Push to GitHub

```bash
git init
git add .
git commit -m "Initial commit: Snj Laravel Shop starter box"
git branch -M master
git remote add origin https://github.com/snj-shvchnk/snj-laravel-shop.git
git push -u origin master
```

## License

MIT
