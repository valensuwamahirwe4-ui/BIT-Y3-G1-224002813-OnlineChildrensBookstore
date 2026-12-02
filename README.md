# Readers: Online Bookstore

**Student:** UWAMAHIRWE VALENS: 224002813  
**Course:** Web Programming (University of Rwanda, CBE, BIT)  
Customers browse books by title, author, age group, and color, add them to a cart and place orders. The admin manages books (stock/prices) and processes orders.

Built with **vanilla PHP 8, MySQL (PDO), JavaScript, CSS**: no frameworks, no Bootstrap.

## Repository overview

The project is organized into application code, public web assets, database scripts, and supporting documentation:

```text
bookstore/
|-- config/       Application configuration
|-- docs/         API, architecture, database, deployment, security, and testing notes
|-- evidence/     Project test/demo evidence
|-- public/       Web entry point and public assets (set this as the web root)
|-- src/          Controllers, models, services, support code, and views
|-- storage/      Private application logs; do not publish log files
|-- schema.sql    Database schema
|-- seed.sql      Demo data and accounts
|-- README.md     Project description and setup guide
|-- TEST_PLAN.md  Manual test cases
`-- DEMO_SCRIPT.md  Short project presentation outline
```

GitHub repository name: `BIT-Y3-G1-224002813-OnlineChildrensBookstore`  
Suggested GitHub description: **Online children's bookstore where parents browse and order books and an admin manages inventory and orders.**

## 1. Setup (XAMPP / WAMP / PHP built-in server)

Requirements: PHP 8.0+ with `pdo_mysql`, MySQL 8 or MariaDB 10.5+.

1. Copy the `bookstore/` folder anywhere (e.g. `htdocs/bookstore`).
2. Start Apache and MySQL from the XAMPP control panel. Import the database (phpMyAdmin → Import, or the command line):
   ```bash
   mysql --host=127.0.0.1 --user=root < schema.sql
   mysql --host=127.0.0.1 --user=root < seed.sql
   ```
   `schema.sql` intentionally drops and recreates the four project tables. Back up any existing bookstore data before importing it. Import `seed.sql` once after the schema.
   For an existing installation, run `migration-age-10-plus.sql` once instead; it moves books into the new age bands and adds learning titles without dropping existing data.
3. Check `config/config.php`. Default credentials: host `127.0.0.1`, database `bookstore`, user `root`, password empty.  
   Better practice: set environment variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` (never commit real passwords).
4. Start the app. **The web root is `public/`**:
   ```bash
   php -S localhost:8000 -t public
   ```
   Then open <http://localhost:8000/index.php>. (With XAMPP, point the virtual host / document root at `bookstore/public`, or open `http://localhost/bookstore/public/`.)
5. Make sure `storage/` is writable (the private error log `storage/app.log` is written there).

### Windows / XAMPP quick start

Open PowerShell in the project folder. Start Apache and MySQL in the XAMPP control panel, import the schema and seed as above, then run:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t 'C:\xampp\htdocs\bookstore\public'
```

Open <http://127.0.0.1:8000/index.php?route=books>. To syntax-check every PHP file:

```powershell
Get-ChildItem . -Recurse -Filter *.php | ForEach-Object { & 'C:\xampp\php\php.exe' -l $_.FullName }
```

### Demo accounts (from `seed.sql`)

| Role | Email | Password |
|---|---|---|
| Admin | admin@gmail.com | `Admin@1234` |
| Customer | parent1@gmail.com | `Parent@1234` |
| Customer | parent2@gmail.com | `Parent@1234` |

Change these passwords before any real deployment. Registration always creates a `customer`; the admin exists only through the seed.

## 2. Architecture (three-tier / MVC)

```
public/index.php          front controller + routing + autoloader (only web-visible PHP)
public/assets/            css/style.css, js/app.js (live search, confirm, validation hints)
src/Controllers/          coordinate request -> validator -> model -> view/redirect
src/Models/               PDO prepared statements only (User, Book, Order)
src/Services/             BookValidator, UserValidator (reusable rules, no HTML)
src/Support/              Database, Config, Auth, Csrf, Flash, View, Logger, helpers
src/Views/                templates; all output escaped with e() = htmlspecialchars
config/config.php         settings (env-var overridable)
schema.sql, seed.sql      database
```

## 3. Database (3NF)

`users 1—N orders 1—N order_items N—1 books`. Keys: PKs on every table; FKs `orders.customer_id → users`, `order_items.order_id → orders` (CASCADE), `order_items.book_id → books` (RESTRICT, so a book already sold cannot be deleted). `UNIQUE(order_id, book_id)` prevents duplicate lines. `orders.total` and `order_items.unit_price` are intentional price snapshots.

## 4. Routes (`index.php?route=...`)

| Route | Method | Access | Purpose |
|---|---|---|---|
| `books` | GET | public | Full catalogue, search, age and color filters (works without JS) |
| `book&id=` | GET | public | Book details |
| `register`, `register-save` | GET, POST | public | Create account |
| `login`, `login-submit`, `logout` | GET, POST, POST | public / user | Authentication |
| `cart`, `cart-add`, `cart-update`, `cart-remove`, `checkout` | GET/POST | logged in | Cart and order creation |
| `orders`, `order&id=` | GET | logged in | Own orders (admin: all) |
| `order-edit&id=`, `order-save` | GET, POST | order owner | Edit quantities on own pending order; reserves/releases stock and recalculates its total |
| `order-cancel` | POST | owner | Cancel own pending order |
| `admin-books`, `book-form`, `book-save`, `book-bulk-save`, `book-delete` | GET/POST | admin | **Full CRUD on books**, including bulk title, price, and stock edits |
| `order-status` | POST | admin | Update order status |
| `order-delete` | POST | owner or admin | Delete order |
| `api-books` | GET | public | JSON API (below) |

**CRUD coverage:** `books` = Create/Read/Update/Delete (admin). `orders` = Create (checkout), Read (list/detail), Update (pending-order quantities/status/cancellation), Delete (owner or admin; order items cascade). Editing a pending order changes existing item quantities (0 removes an item); at least one item must remain. Order item prices remain their original snapshots. No database schema change is needed.

## 5. JSON API: live search

`GET index.php?route=api-books&q=<text>&age_group=<10-14|15-19|20-24|25%2B>&color=<coral|blue|green|purple>`

```json
{ "data": [ { "id": 3, "title": "...", "author": "...", "age_group": "10-14", "price": 7500, "stock": 20 } ],
  "meta": { "count": 1 } }
```

| Status | When |
|---|---|
| 200 | success (empty `data` is valid) |
| 400 | invalid `age_group`, `color`, or search text > 100 characters |
| 405 | method other than GET |
| 500 | unexpected failure (generic message; details only in `storage/app.log`) |

The stock page shows all books by default. Choose an age range or its associated color (coral: 10–14, blue: 15–19, green: 20–24, purple: 25+) to filter. Each card shows the illustration, title, author, age range, price, and available stock; select a title or Details to open the book page.

The JS in `app.js` debounces input (300 ms), cancels obsolete requests with `AbortController`, checks `response.ok`, shows loading/success/error states and builds the DOM with `textContent` (no HTML injection). If JavaScript is disabled, the same search works as a normal GET form.

## 6. Security checklist

| Control | Where |
|---|---|
| Prepared statements everywhere (PDO, emulation off) | `src/Models/*` |
| Output escaping `htmlspecialchars` | `e()` helper in all views; `textContent` in JS |
| CSRF token on every POST (`hash_equals`) | `Csrf::verify()` via `BaseController::requirePost()` |
| Passwords: `password_hash()` / `password_verify()` | `AuthController`, seed |
| Server-side validation | `BookValidator`, `UserValidator`, cart quantity checks |
| Authorisation (not only login) | `requireAdmin()`, order ownership check (404 for others' orders) |
| Role cannot be set from the form | `User::create()` hard-codes `customer` |
| Session: `session_regenerate_id` on login, HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode | `Auth`, `public/index.php` |
| Generic errors, private log | `set_exception_handler`, `Logger` |
| Prices/stock never trusted from the browser; checkout, pending-order edits, status changes, cancellation, and deletion use transactions with row locks. Editing reserves/releases the stock difference; deleting a pending order restores reserved stock, while deleting a paid/shipped order does not | `Order` model |
| Same message for wrong email/password | `AuthController::login()` |

## 7. Tests and evidence

See **`TEST_PLAN.md`** (20 test cases covering happy, failure, security, cart CRUD, order editing/deletion, age/color browsing, and order statuses). Run the remaining manual cases and fill in the *Result* and *Evidence* columns (screenshots go in `evidence/`). The source includes a 2–3 minute presentation outline in **`DEMO_SCRIPT.md`**; use it for a live demo or record it as a video.

**Validation evidence from this build:** PHP syntax check passed for all 36 PHP files and JavaScript syntax passed; customer and admin demo logins succeeded; book CRUD (create, edit, delete) succeeded and the temporary test book was removed; cart add/read/update/remove, live totals, and invalid-quantity handling passed; order creation, customer cancellation, admin status update, and admin deletion passed, with stock restored and temporary orders removed. Live search returned the matching book, and the API returned HTTP 400 for an invalid age group and HTTP 405 for a non-GET request. At a 390px viewport there was no horizontal page overflow, the mobile menu opened, and server-rendered forms worked with JavaScript disabled. These are smoke checks, not a claim that every case in `TEST_PLAN.md` has been run.

Test summary to complete after running the full plan:

| Total | Passed | Failed |
|---|---|---|
| 20 | _fill in_ | _fill in_ |

## 8. Known limitations / next improvements

No payment gateway (orders start as `pending`); no login rate-limiting or pagination; no password reset email. The catalogue uses locally stored age-group illustrations as book covers. Next steps: rate limiting, pagination, and automated PHPUnit tests.

## 9. Deployment and rollback (short)

Create DB + least-privilege user (not `root`) → import schema/seed → upload with `public/` as web root → set `DB_*` env vars, `APP_DEBUG` unset → verify HTTPS and cookie flags → run smoke tests (TC-01, TC-05, TC-09). **Back up the database (`mysqldump bookstore > backup.sql`) before any migration**; rollback = restore the dump and the previous code folder.

## 10. Submission checklist

- Create the GitHub repository as `BIT-Y3-G1-224002813-OnlineChildrensBookstore` with the description shown in the repository overview.
- Push the source, `schema.sql`, `seed.sql`, this README, `TEST_PLAN.md`, `DEMO_SCRIPT.md`, and any test evidence. Do not push real credentials, `.env` files, database backups, or `storage/app.log`.
- Add GitHub user `bemmy2005` as a repository collaborator.
- Submit the repository URL and this summary on the LMS: **An online children's bookstore where parents can browse children's books, add them to a cart, and place orders. An administrator manages book stock, prices, and orders.**
- Present a live demo or submit a 2–3 minute video following `DEMO_SCRIPT.md`.
