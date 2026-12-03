# BookManager

BookManager is a standalone PHP/MySQL project. This repository contains the application at its root, separate from the classroom exercises repository.

**Live application:** https://juliorijo.alwaysdata.net/

**Source repository:** https://github.com/juliorijo/bookmanager

**Final report (3 pages):** [Architecture and deployment PDF](docs/BookManager-Architecture-Deployment.pdf)

The application requires the BookManager administrator account created during initial setup. Hosting, FTP and MySQL credentials are not application login credentials. Share application access with the instructor privately; never publish passwords in this repository or the report.

## Database setup

Create a **new, empty database** for BookManager, then import `database/import.sql` into that database. The scoped import creates only `publicadores`, `tiendas`, `titulos`, and the application-owned `bookmanager_admins`; it does not create a database, drop tables, or alter an existing table. It includes the source dump's three publishers, seven stores, and eighteen titles. Do not import the full source dump into a shared or production database: it contains unrelated library tables and sample data.

For example, from a shell with the MySQL client, after selecting the new database:

```sh
mysql --host=127.0.0.1 --user=YOUR_DATABASE_USER --password YOUR_DATABASE_NAME < database/import.sql
```

The password prompt is intentional; do not put a real password in this command or commit it. The SQL can also be imported into the newly created database through the hosting provider's database import tool.

The source tables retain their original MyISAM engine, `latin1` character set, varchar IDs and widths, columns, and nullable title fields. `CREATE TABLE IF NOT EXISTS` leaves pre-existing tables untouched, and `INSERT IGNORE` skips duplicate primary keys on reruns; it does not update existing rows. Compare any existing tables with the source schema before using them. The app-owned admin table has a unique setup slot so only the initial admin can be created through the setup flow.

Integration tests require a **disposable, empty MySQL database** whose name ends in `_test`. Set `BOOKMANAGER_TEST_DSN`, `BOOKMANAGER_TEST_USER`, and `BOOKMANAGER_TEST_PASSWORD` only in the test process. Never point integration tests at a real or shared database.

## Requirements and architecture

- PHP 8.2 or newer in the PHP 8.x series, with PDO and PDO MySQL enabled.
- MySQL with support for the source tables' MyISAM/latin1 definitions and InnoDB for the app-owned admin table.
- A web server configured to serve `public` as the document root. The PHP entry point is `public/index.php`; routes use query parameters, so rewrite rules are not required.
- No PHP framework or Composer dependency is required to run the application. Composer installs PHPUnit only for development tests. Bootstrap 5 CSS is loaded from its public CDN, so browsers need internet access to receive the Bootstrap styling.

The front controller loads the app bootstrap, configuration, repositories, and controllers. PDO repositories bind user values; validators enforce source field limits and publisher choices; session authentication, CSRF verification, and HTML escaping protect state changes and rendered values. Views share a compact light dashboard with Inicio, Tiendas, and Títulos pages.

## Configure credentials

The app reads `BOOKMANAGER_DB_HOST`, `BOOKMANAGER_DB_NAME`, `BOOKMANAGER_DB_USER`, `BOOKMANAGER_DB_PASSWORD`, and optionally `BOOKMANAGER_DB_CHARSET` from the process environment. Set them in the hosting control panel or local shell; do not commit real credentials. `.env.example` is a placeholder reference only; the app does not load dotenv files. In PowerShell, for example:

```powershell
$env:BOOKMANAGER_DB_HOST = "127.0.0.1"
$env:BOOKMANAGER_DB_NAME = "YOUR_DATABASE_NAME"
$env:BOOKMANAGER_DB_USER = "YOUR_DATABASE_USER"
$env:BOOKMANAGER_DB_PASSWORD = "YOUR_DATABASE_PASSWORD"
$env:BOOKMANAGER_DB_CHARSET = "utf8mb4"
```

Alternatively, create the untracked `config/config.local.php` using `config/config.example.php` as a template. It must return an array with `host`, `database`, `username`, `password`, and `charset`; replace every placeholder and keep the file outside version control and outside the public document root. Environment values take precedence over local-config values. Never expose a database password in screenshots, tickets, or URLs.

Before initial setup, also configure `BOOKMANAGER_SETUP_TOKEN` as a randomly generated secret with at least 32 characters (use 32 random bytes, hex-encoded). The setup page is unavailable when this value is missing or too short, and the submitted secret is compared in constant time. Keep it private and do not put it in a URL or source file. After the first administrator has been created, remove this secret from the hosting environment; the app will keep setup closed because the admin account already exists.

In PowerShell, generate a one-time value without printing it:

```powershell
$bytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes)
$env:BOOKMANAGER_SETUP_TOKEN = [BitConverter]::ToString($bytes).Replace("-", "").ToLowerInvariant()
$rng.Dispose()
```

## Import, run, and create the administrator

1. Create a new, empty application database and configure its credentials as above.
2. Select that database in phpMyAdmin or the MySQL client, then import `database/import.sql`. The import is repeatable, but it does not repair or replace existing rows or incompatible tables. Review any reused database against the source schema first.
3. Configure the web server's document root to `public`; keep `src`, `config`, and `database` outside the public web root. If the hosting plan cannot point its document root at this folder, settle the provider-specific file layout and protect non-public files before uploading; that alternate layout is not verified by this project.
4. Configure the one-time setup secret in the hosting environment and visit `https://YOUR_SITE/index.php?page=setup`. Enter that secret to create the initial administrator, using a password of at least 12 characters. Remove the setup secret afterward. Setup is then closed and cannot be used to add another account. Sign in at `https://YOUR_SITE/index.php?page=login`.
5. Use HTTPS for all production traffic. The app marks the session cookie secure when the request uses HTTPS, and also enables HttpOnly, SameSite=Lax, and strict session IDs. Use the hosting panel to enable HTTPS before entering credentials.

For local development, set the database environment variables and, from this directory, run:

```sh
php -S 127.0.0.1:8000 -t public
```

Then open `http://127.0.0.1:8000/`. Do not use the built-in server as a production web server.

## Backups and verification

Back up the complete application database, including the MyISAM source tables and the InnoDB `bookmanager_admins` table, before schema or data changes. Keep exported backups private and encrypted. Because the supplied business tables use MyISAM, use the hosting provider's database export procedure or a dump that locks tables; do not assume InnoDB's `--single-transaction` option provides a consistent snapshot for them. Test a restore into a separate database.

Install the development-only test dependency with `composer install`. This does not add a runtime dependency to the application. With a disposable MySQL test database configured as above, run from the repository root:

```powershell
vendor/bin/phpunit --no-coverage --bootstrap tests/bootstrap.php tests/Unit
vendor/bin/phpunit --no-coverage --bootstrap tests/bootstrap.php tests/Integration
```

The HTTP request-flow test starts a loopback PHP server and writes only to the `_test` database.

For the mobile logout browser check, run the app with a disposable demo database and administrator, then set `BOOKMANAGER_BROWSER_URL`, `BOOKMANAGER_BROWSER_USER`, and `BOOKMANAGER_BROWSER_PASSWORD` to that local instance. Run `python tests/Browser/mobile_logout.py` from the repository root. The check requires Python Playwright and Google Chrome and signs out its own browser session.

The images in `docs/capturas-locales/` show the original local demonstration. The images in [`docs/capturas-remotas/`](docs/capturas-remotas/) were captured from the live alwaysdata application, the hosting panel and phpMyAdmin on December 3, 2026, with the owner's permission. They contain no passwords or setup secrets.

To regenerate the three-page architecture and deployment report, install Python's `reportlab` and `Pillow` packages and run `python docs/generate-report.py`. The report uses the saved remote screenshots, not mockups. Some images are cropped only to focus on the relevant panel area; the original captures remain in `docs/capturas-remotas/`.

## Hosting status

BookManager is deployed at **https://juliorijo.alwaysdata.net/** using **alwaysdata**, an alternative permitted by the assignment's "InfinityFree or similar" requirement. InfinityFree was not used for the final deployment.

- Runtime: PHP 8.3 with PDO MySQL; the provider runs MariaDB 11.8.
- Site document root: `/home/juliorijo/bookmanager-alwaysdata/public`. Application classes and configuration are outside the public directory.
- Database: the scoped import created the original business tables with 3 publishers, 7 stores and 18 titles, plus the app-owned administrator table.
- Connection: the site's **Environment variables** supply the database settings. A dedicated MySQL user is restricted to the BookManager database. No production password is stored in this repository.
- Production PHP settings: `display_errors = Off` and `log_errors = On`.
- The owner created the first administrator, signed in successfully and removed `BOOKMANAGER_SETUP_TOKEN`. The initial setup page is closed after account creation.

### Remote CRUD acceptance check — December 3, 2026

The following checks ran through the authenticated application's real HTTPS forms, against the remote database:

| Module | Create and read | Update and read | Delete and verify |
| --- | --- | --- | --- |
| Stores | Created temporary store `ZQ43`; confirmed it in the list. | Changed its name to `Prueba CRUD editada`; confirmed persistence. | Deleted only `ZQ43`; original 7 stores remain. |
| Titles | Created temporary title `ZQ0043` with publisher `0736` and price `12.50`; confirmed it in the list. | Changed its name, price to `19.95` and publisher to `0877`; confirmed persistence. | Deleted only `ZQ0043`; original 18 titles remain. |

The dashboard and both catalog pages loaded successfully after these checks. phpMyAdmin confirmed 3 publishers, 7 stores, 18 titles and 1 administrator. These are manual remote acceptance checks, not a claim that the automated test suite was rerun on production. Never point the automated integration suite at this live database.
