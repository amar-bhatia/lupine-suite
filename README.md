# Lupine Suite – single company, India edition (POS / Finance / GST)

One-company billing, POS, stock, purchases, expenses, fixed assets and GST (GSTR-1 / GSTR-3B) software for India.
Built on **CodeIgniter 4 (CI4)** (v4.6) in PHP with MySQL. **AI-assisted development is supported:** the repo ships project instructions, reference docs and skills in `.claude/` so AI coding assistants (such as Claude Code) can work in it safely.

[![AI Assisted](https://img.shields.io/badge/AI-Assisted-blueviolet?logo=anthropic&logoColor=white)](https://claude.com/claude-code)

* **Using the software?** Open the built-in user guide at `/help/` (for example `http://localhost/pos_single/help/`).
* **Working on the code?** Read `.claude/CLAUDE.md` first, then `.claude/docs/`.
* **This file** is the developer setup guide.

---

## 1. What you need

You need a web server, PHP and MySQL. Any "stack" that gives you those three will do.

| Part | Requirement |
|---|---|
| PHP | 8.1.* or newer (> 8.1) |
| PHP extensions | `intl`, `mbstring`, `mysqli` (mysqlnd), `curl`, `gd`, `zip`, `xml`, `fileinfo`, `openssl` |
| Database | MySQL 8.x (developed on 8.4). MariaDB 10.6+ should also work but is not the tested target |
| Web server | Apache 2.4 with `mod_rewrite`, or Nginx + PHP-FPM |
| Composer | **Required.** `vendor/` is git-ignored, so install [Composer](https://getcomposer.org/download/) and run `composer install` after cloning |
| Browser | Any current Chrome, Edge or Firefox |

### Pick a stack for your operating system

| OS | Easiest option | Notes |
|---|---|---|
| **Windows** | **WampServer** or **XAMPP** | Includes Apache, PHP and MySQL/MariaDB. WAMP is what the project is developed on. Use a PHP 8.x build and a MySQL 8 build. |
| **macOS** | **MAMP**, **XAMPP**, or Homebrew (`brew install php mysql httpd`) | Laravel Herd / Valet also work for PHP; install MySQL separately. |
| **Linux (Debian / Ubuntu)** | `sudo apt install apache2 mysql-server php php-cli php-mysql php-intl php-mbstring php-curl php-gd php-zip php-xml libapache2-mod-php` and then `sudo a2enmod rewrite` | For Nginx use `nginx php-fpm` instead of Apache (see section 5). |
| **Linux (Fedora / RHEL)** | `sudo dnf install httpd mysql-server php php-mysqlnd php-intl php-mbstring php-gd php-xml php-zip` | Allow `httpd` to write to `writable/` (SELinux: `chcon -R -t httpd_sys_rw_content_t writable`). |
| **Docker** | Any `php:8.3-apache` + `mysql:8` compose file | Enable `intl`, `gd`, `zip`, `mysqli` in the PHP image. |

Start Apache (or Nginx + PHP-FPM) and MySQL before continuing.

## 2. Get the project

Copy or clone the project into your web server's document folder **in a folder named `pos_single`**, so that it is reachable at
`http://localhost/pos_single/`.

| Stack | Typical folder |
|---|---|
| WampServer | `C:\wamp64\www\pos_single` |
| XAMPP (Windows) | `C:\xampp\htdocs\pos_single` |
| XAMPP / MAMP (macOS) | `/Applications/XAMPP/htdocs/pos_single` or `/Applications/MAMP/htdocs/pos_single` |
| Apache on Linux | `/var/www/html/pos_single` |

The `vendor/` folder is not in the repository (it is git-ignored), so install [Composer](https://getcomposer.org/download/) and run this in the project folder before anything else:

```bash
composer install
```

The web root is the **project folder itself**: `index.php` and `.htaccess` are in the root, not in a `public/` folder. The bundled
`.htaccess` sends every request that is not a real file to `index.php`, so Apache must allow it (`AllowOverride All`, which WAMP/XAMPP
do by default).

**Linux only:** let the web server write to the cache, logs, sessions and uploads:

```bash
sudo chown -R www-data:www-data writable      # Fedora/RHEL: apache:apache
sudo chmod -R 775 writable
```

## 3. Create the database

Two SQL files are provided in `database/`. **Import only one of them.** Both create (and first `DROP`) a database named `pos_single`,
so never import either over a database that holds real data.

| File | Contains | Use it when |
|---|---|---|
| `database/pos_single_fresh_install.sql` | Full structure plus reference data (states, cities, banks, units, depreciation masters) and **one placeholder company and two logins**. No clients, items or invoices. | **Recommended.** A clean start for development or a real installation. |
| `database/pos_single_demo.sql` | The fresh install **plus** a worked example business ("Sunrise Trading Company", about 430 invoices and POS bills, clients, vendors, items, stock, expenses, assets, leads…). | You want to see how the software behaves with realistic data before you touch anything. The screenshots in the user guide are taken from it. |

Import with the MySQL command-line client (use the one that belongs to your stack, e.g. WAMP: `C:\wamp64\bin\mysql\mysql8.x.x\bin\mysql.exe`):

```bash
# Recommended
mysql -u root -p < database/pos_single_fresh_install.sql

# Or, to explore with sample data
mysql -u root -p < database/pos_single_demo.sql
```

You can also import the file through phpMyAdmin (Import tab) – leave the database selection empty because the file creates the database itself. If
the file is very large for phpMyAdmin, use the command line.

## 4. Configure

This project is built on **CodeIgniter 4**, so configuration lives in `app/Config/*.php` and is overridden per machine by a `.env` file.
`.env` is git-ignored (it can hold secrets), so a template, `.env.example`, is provided. Create your own copy first:

```bash
cp .env.example .env          # Windows (cmd): copy .env.example .env
```

Then edit `.env` and change **at least** the database credentials, `app.baseURL` and (optionally) the `mail.*` values below. Never commit `.env`.

### Database connection
**Recommended:** set the connection in `app/Config/Database.php` (the `$default` array: `hostname`, `username`, `password`, `database`, `port`).
The defaults there are host `localhost`, port `3306`, user `root`, database `pos_single`. Change the username, password and port to match your MySQL server.

Alternatively, override them in `.env` by adding these lines (values in `.env` take priority over `Database.php`):

```ini
database.default.hostname = localhost
database.default.database = pos_single
database.default.username = root
database.default.password = your-password
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### Base URL
In `.env`, `app.baseURL` must match the address you open in the browser, with the trailing slash:

```ini
app.baseURL = 'http://localhost/pos_single/'
```

Using a different folder name, a virtual host, or another port? Change it here (for example `http://pos.test/`). The cookie names are already
set to `pos_single_*`, so the app does not clash with other CodeIgniter apps on the same host.

`CI_ENVIRONMENT = development` shows detailed errors. Set it to `production` for a live server. `.env` holds secrets: never commit it (commit changes to `.env.example` instead, with blank values).

### Email (optional)
Fill the `mail.*` values in `.env` (SMTP host, port, user, password, from address) to enable "Mail Invoice", expiry reminders and the forgot-password OTP. Leave them empty and
the rest of the software works without email.

## 5. Run the migrations

```bash
cd /path/to/pos_single
php spark migrate
```

This applies any schema changes in `app/Database/Migrations/` that your database does not have yet. The install files already contain every change made so
far, and the migrations check before they alter anything, so on a freshly imported database this is safe and just records them. **Run it again whenever you pull a newer version of the project.**

Useful extras:

```bash
php spark migrate:status     # which migrations have run
php spark routes             # list every route
php -l path/to/File.php      # PHP syntax check
```

> Changing the schema yourself? Write a new migration (with `up()` and `down()`) **and** fold the same change into both SQL files in `database/`. No loose `.sql` files. See rule 11 in `.claude/CLAUDE.md`.

## 6. Open the application

Browse to `http://localhost/pos_single/` – you are redirected to the login page.

| Login | Email | Password | Access |
|---|---|---|---|
| Administrator | `admin@example.com` | `123456` | Full |
| Limited user | `user@example.com` | `123456` | Limited |

Both files create these logins. **Change the passwords** (your name, top right → Reset Password) and the company profile (Settings → Company) as your first step on any
installation that is not a throw-away.

Next steps: read the user guide at `/help/` (start with "First-time setup" if you used the fresh install).

---

## Web server notes

### Apache
Nothing special on WAMP/XAMPP. On Linux make sure `mod_rewrite` is on (`sudo a2enmod rewrite`) and that the directory is allowed to use `.htaccess`:

```apache
<Directory /var/www/html/pos_single>
    AllowOverride All
    Require all granted
</Directory>
```

### Nginx (PHP-FPM)
Project served from `/pos_single/`:

```nginx
location /pos_single/ {
    try_files $uri $uri/ /pos_single/index.php?$query_string;
}
location ~ \.php$ {
    include fastcgi_params;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # adjust to your PHP-FPM socket
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
location ~ /(\.env|\.claude|writable|app|vendor|database)/ { deny all; }   # keep private files private
```

Nginx does not read `.htaccess`, so the `try_files` line replaces it.

### Production hygiene
The project root is the web root, so on a public server block direct web access to `.env`, `app/`, `vendor/`, `writable/`, `database/` and `.claude/` (the Nginx rule above does this; on Apache add equivalent `Require all denied` rules) and set `CI_ENVIRONMENT = production`.

## Scheduled jobs (optional)

Run these from cron (Linux/macOS) or Task Scheduler (Windows), for example daily:

```bash
php index.php cron/stock-expiry-mail        # e-mails the expiring-stock reminders (needs mail.* settings)
php index.php cron/remove-perished-stock    # writes off perished batches from stock
```

## Troubleshooting

| Problem | Fix |
|---|---|
| Every page except the login shows 404 | `mod_rewrite` is off or `AllowOverride` is `None`; on Nginx the `try_files` rule is missing. |
| Blank page or "Whoops" | Set `CI_ENVIRONMENT = development` and read `writable/logs/`. Usually a missing PHP extension (`intl` is the common one). |
| "Unable to connect to the database" | Check MySQL is running and the credentials in `.env` / `app/Config/Database.php`; confirm the database `pos_single` exists. |
| Logged out immediately / session errors | Sessions are stored in the database table `registered_user_sessions`. Make sure the import finished without errors, and that `app.baseURL` matches the address in the browser. |
| Uploads (logo, invoice files) fail | `writable/uploads` is not writable by the web server user. |
| `php` is not found in the terminal (Windows) | Add your stack's PHP folder (e.g. `C:\wamp64\bin\php\php8.3.x`) to `PATH`, or call it by its full path. |
| CSS and images missing | `app.baseURL` is wrong, or the folder is not named as in your URL. |

## Folder map

| Path | What |
|---|---|
| `app/Modules/<Module>/` | Feature code (Controllers, Models, Views) |
| `app/Config/Routes.php` | All routes |
| `app/Database/Migrations/` | Schema migrations |
| `database/` | The two install SQL files |
| `assets/` | CSS, JS, images, import sample files (`assets/samples/`) |
| `help/` | The end-user guide (static HTML, generated – see `.claude/help-docs-src/README.md`) |
| `.claude/` | Developer docs and project rules |
| `writable/` | Logs, cache, sessions, uploads (must be writable) |
