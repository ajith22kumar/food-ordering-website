# TastyBite — Food Ordering Website (PHP 8 + MySQL)

A full-stack food ordering platform with a customer-facing site and an admin panel.

## Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap 5, Font Awesome, AOS animations, SweetAlert2
- **Backend:** PHP 8 (PDO + prepared statements)
- **Database:** MySQL 8
- **Charts:** Chart.js (admin dashboard)

---

## 1. Setup with XAMPP (recommended)

1. Install [XAMPP](https://www.apachefriends.org/) with Apache, MySQL, and PHP.
2. Open the **XAMPP Control Panel** and click **Start** next to Apache and MySQL.
3. Copy this entire `FoodOrdering` folder into your `htdocs` directory:
   - Windows: `C:\xampp\htdocs\FoodOrdering`
   - Mac: `/Applications/XAMPP/htdocs/FoodOrdering`
4. Open `http://localhost/phpmyadmin`, click **Import**, choose `database/food_ordering.sql`, click **Go**.
5. Visit `http://localhost/FoodOrdering/` in your browser.

### Editing in VS Code
Open the **same folder you copied into `htdocs`** directly in VS Code (`File → Open Folder`).
Saving a file there is saving the live file XAMPP serves — just refresh your browser after each save. No build step.

---

## 2. Default Login Credentials

| Role  | Email                       | Password   |
|-------|------------------------------|------------|
| Admin | admin@foodordering.com      | Admin@123  |
| Admin | manager@foodordering.com    | Admin@123  |
| User  | aisha@example.com           | User@123   |
| User  | rohan@example.com           | User@123   |
| User  | priya@example.com           | User@123   |

Admin panel: `http://localhost/FoodOrdering/admin/`

---

## 3. Database Configuration

Edit `config/database.php` if your MySQL credentials differ from XAMPP defaults:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'food_ordering');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default is empty
```

---

## 4. Folder Structure

```
FoodOrdering/
├── index.php, menu.php, cart.php, checkout.php, ...   # User-facing pages
├── ajax/              # AJAX endpoints (cart, wishlist)
├── admin/             # Admin panel (dashboard, CRUD, orders, etc.)
├── assets/            # CSS / JS / images (user site)
├── config/            # config.php, database.php
├── includes/          # auth, security, session, functions, templates
├── uploads/foods/     # Food images (uploaded via admin panel)
├── uploads/users/     # User profile images (reserved for future use)
└── database/
    └── food_ordering.sql
```

---

## 5. Features Implemented

**User site:** registration/login, browse menu with search/filter/sort, food
detail pages with reviews, cart (AJAX add/update/remove), wishlist, multi-address
checkout with coupon codes, COD + demo Razorpay/Stripe payment selection, order
history with per-item reviews, profile editing, password change.

**Admin panel:** dashboard with revenue chart and stats, full food CRUD with
image upload, category CRUD, order management with status updates, user
management (block/unblock), coupon CRUD, review moderation.

**Security:** prepared statements everywhere (SQL injection protection),
CSRF tokens on every form/AJAX POST, bcrypt password hashing, XSS escaping via
the `e()` helper, hardened session cookies (HttpOnly, SameSite), security
response headers.

---

## 6. Important Notes Before Going Live

- **Sample images** in `uploads/foods/` are solid-color placeholders generated
  for this demo (no internet access was available while building this, so no
  real photos were fetched). Replace them via **Admin → Foods → Edit → Replace
  Image** once the site is running.
- **Payment gateways** (Razorpay/Stripe) are wired up in **demo/test mode only**.
  The checkout flow records the order and marks payment as "paid" without
  contacting a real payment processor. To accept real payments, add your live
  API keys to `config/config.php` and integrate the gateways' actual JS SDKs
  on the checkout page.
- **`display_errors`** is turned on in `config/config.php` for local
  development. Turn it off before deploying anywhere public.
- This project was hand-written and manually syntax-checked (brace/paren
  balance, INSERT column-count verification) since no PHP/MySQL runtime was
  available in the build environment — but it has **not been executed against
  a live server**. Test thoroughly in your XAMPP setup, especially the
  checkout transaction flow, before relying on it.

---

## 7. Troubleshooting

- **"Database connection failed"** → check `config/database.php` credentials
  and confirm you imported `food_ordering.sql`.
- **Blank page / no errors shown** → check `error_reporting` in
  `config/config.php`, or check Apache's error log
  (`C:\xampp\apache\logs\error.log` on Windows).
- **Images not uploading** → ensure `uploads/foods/` is writable by the web
  server.
- **CSS/icons not loading** → this project pulls Bootstrap/Font Awesome/AOS
  from CDNs, so it requires an internet connection in the browser even though
  the backend runs locally.
