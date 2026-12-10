# ☕ Kopipiro — Coffee Shop Ordering App

Case study project (Section 9, Web Programming). A web app for the coffee shop **Kopipiro**:
the owner manages products, customers order coffee and other items, and cashiers handle their own orders.

Stack: **PHP 8 · MySQL (mysqli, prepared statements) · Bootstrap 5 · Chart.js**. No Composer needed.

## Requirements → how they are implemented

| Requirement (from the case) | Implementation |
|---|---|
| Admin adds products, uploads image, sets price | `owner/products.php`, `owner/product_form.php` (upload validated by real MIME type, max 2 MB, random filename) |
| Registered **and logged-in** customer gets **10% off**; guest pays normal price | `unit_price()` in `includes/bootstrap.php` — discount only when session role is `customer`. A guest can log in mid-shopping and the cart is repriced |
| Also sells toast, non-caffeine drinks, etc. | `categories` table: Coffee, Non-Coffee Drinks, Toast & Snacks |
| 1. Customer explores products: description, rating, price | `index.php` (search + category filter), `product.php` (reviews; customers can rate products they ordered) |
| 2. Order several products | session cart: `cart.php` |
| 3. Checkout lists products with discounted prices | `checkout.php` (list price struck through, discounted price, subtotal, discount, total) |
| 4. Users: owner, customer, cashier | `users.role` ENUM; server-side guard `require_role()` on every protected page |
| 5. Cashier only sees orders they manage | `cashier/orders.php` always filters `cashier_id = <me>`; `order.php` / `order_status.php` return **403** for other cashiers' orders |
| 6. Owner sees all orders, sales chart, downloads Excel | `owner/dashboard.php` (3 charts + KPIs), `owner/orders.php` (filters), `owner/export.php` (real `.xlsx`, 3 sheets) |

**How an order reaches a cashier:** at checkout the order is automatically assigned to the cashier with the fewest active
(pending/preparing) orders. The owner can reassign any order from *All Orders*.

## Run it (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\kopipiro` and start **Apache** + **MySQL**.
2. Import `database.sql` (phpMyAdmin → Import, or `mysql -u root < database.sql`).
   It creates the database `db_kopipiro` with demo products, ~100 demo orders and ratings.
   *(It drops and recreates `db_kopipiro`.)*
3. Open <http://localhost/kopipiro/>. DB credentials are in `config.php` (XAMPP default: `root`, no password).

### Demo accounts

| Role | Username | Password |
|---|---|---|
| Owner | `owner` | `owner123` |
| Cashier | `kasir1`, `kasir2` | `kasir123` |
| Customer (member) | `budi`, `sari` | `customer123` |

Guests do not need an account: just add to cart and check out with a name (normal price).

## Security notes
- All SQL uses prepared statements; all output is escaped with `htmlspecialchars()`.
- Passwords are stored with `password_hash()` (bcrypt) and checked with `password_verify()`; session id regenerated on login.
- CSRF token on every state-changing form; all changes use POST.
- Role checks happen on the server, not only by hiding buttons.
- Uploads: MIME sniffed with `finfo`, `getimagesize()` check, random file names, script execution denied in `uploads/`.
- Order items store a snapshot of the product name and prices, so history stays correct when products change.

## Project structure
```
config.php               database settings
database.sql             schema + demo data
includes/bootstrap.php   session, DB helpers, auth, CSRF, pricing, cart
includes/header.php      navbar        includes/footer.php
includes/xlsx.php        minimal .xlsx writer (ZipArchive)
index.php product.php review.php        browse + ratings
cart.php checkout.php order.php my_orders.php
login.php register.php logout.php
order_status.php         change status / assign cashier (owner, cashier)
owner/                   dashboard, orders, products, product_form, cashiers, export
cashier/orders.php       only the cashier's own orders
uploads/                 product images uploaded by the owner
```
