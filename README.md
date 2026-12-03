# TastyBite — Food Delivery Website

**Tagline:** Fresh Food. Fast Delivery.  
**Version:** 1.0  
**Stack:** Core PHP 8+, MySQL, Bootstrap 5, HTML5, CSS3, JavaScript  
**Payment:** Cash on Delivery (COD) only

TastyBite is a complete, responsive online food ordering website with a customer panel and a separate admin panel. Customers can browse categories, search food, register, manage a profile, use a database-backed cart, place COD orders and track order status. Administrators can manage categories, products, orders, customers, contact messages and website settings.

---

## 1. Project Structure

```text
FoodDelivery/
├── admin/
│   ├── includes/          # admin header, sidebar and footer
│   ├── index.php          # redirects to login or dashboard
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── categories.php
│   ├── add-category.php
│   ├── edit-category.php
│   ├── products.php
│   ├── add-product.php
│   ├── edit-product.php
│   ├── orders.php
│   ├── order-details.php
│   ├── customers.php
│   ├── messages.php
│   └── settings.php
├── assets/
│   ├── css/               # style.css, responsive.css, admin.css
│   ├── js/                # script.js, admin.js
│   └── images/            # logo and local SVG food/banner artwork
├── config/
│   ├── constants.php
│   └── database.php
├── includes/
│   ├── bootstrap.php
│   ├── header.php
│   ├── footer.php
│   ├── product-card.php
│   ├── functions.php
│   └── auth.php
├── uploads/
│   ├── products/          # admin-uploaded product images
│   └── categories/        # admin-uploaded category images
├── index.php              # Homepage
├── menu.php               # Food menu with search and filters
├── food-details.php
├── about.php
├── contact.php
├── register.php
├── login.php
├── logout.php
├── profile.php
├── cart.php
├── checkout.php
├── order-success.php
├── my-orders.php
├── order-details.php
├── database.sql
├── setup-admin.php        # CLI-only admin account utility
└── README.md
```

---

## 2. XAMPP Setup

### 2.1 Place the project

Copy this folder to:

```text
C:\xampp\htdocs\FoodDelivery\
```

### 2.2 Start services

Open **XAMPP Control Panel** and start:

- **Apache**
- **MySQL**

### 2.3 Import the database

**Option A — phpMyAdmin (recommended for beginners)**

1. Open <http://localhost/phpmyadmin>.
2. Click **Import**.
3. Choose `database.sql` from the project root.
4. Click **Import**.

**Option B — Command line**

```bat
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\FoodDelivery\database.sql
```

If your MySQL root user has a password:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < C:\xampp\htdocs\FoodDelivery\database.sql
```

The SQL file creates `tastybite_db` with all required tables, indexes, foreign keys, sample categories, sample products and default settings. **No administrator account is seeded** so that no password is stored in a public source file.

### 2.4 Database configuration

Default local settings are already in `config/database.php`:

- Host: `localhost`
- Database: `tastybite_db`
- User: `root`
- Password: blank (standard XAMPP default)

For a different MySQL setup, either edit `config/database.php` or set environment variables:

- `TASTYBITE_DB_HOST`
- `TASTYBITE_DB_NAME`
- `TASTYBITE_DB_USER`
- `TASTYBITE_DB_PASS`

---

## 3. Create an Administrator Account

Run the CLI-only setup script from a command prompt:

```bat
cd C:\xampp\htdocs\FoodDelivery
C:\xampp\php\php.exe setup-admin.php "Administrator" "admin@example.com" "ChooseAStrongPassword@123" "6543210"
```

Password rules:

- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number

If the email already belongs to an admin, the script updates that admin's name, phone and password. If it belongs to a customer, the script refuses to change it.

The script **does nothing when opened in a browser**. You may delete `setup-admin.php` after creating your admin account.

---

## 4. Access the Website

| Area | URL |
| --- | --- |
| Customer website | <http://localhost/FoodDelivery/> |
| Admin login | <http://localhost/FoodDelivery/admin/> |

---

## 5. Default Configuration

The homepage and cart use values from the `settings` table:

- Website name and tagline
- Contact email, phone and address
- Delivery charge (default: ₹40.00)
- Footer information
- Homepage special offer (only shown when enabled)

Change all of these from **Admin Panel → Settings**. Product and category changes also appear immediately on customer pages.

---

## 6. Important Business Rules

- Customers can browse products without logging in.
- Customers must log in before using the cart or placing an order.
- Only available products in active categories can be ordered.
- Only Cash on Delivery is supported.
- Cart quantities are positive integers, capped at 10 per product.
- All prices and delivery charges are recalculated from MySQL on the server.
- Orders are saved with a unique order number inside a MySQL transaction.
- Order items store a name and price snapshot so old orders stay accurate.
- Cancelled orders are excluded from revenue.
- Customers can only see their own orders.
- Admin order status changes appear on the customer's My Orders page.
- COD payments start as **Pending**; only an admin can mark them **Paid** after cash collection.

---

## 7. Testing Guide

### 7.1 Customer flow

1. Open <http://localhost/FoodDelivery/>.
2. Confirm categories and popular products render from MySQL.
3. Use the navbar search and the menu filters (category, sort).
4. Open a product detail page and check the quantity control.
5. Register a new customer account and log in.
6. Add products to the cart; update, decrease and remove quantities.
7. Verify subtotal + delivery charge = grand total.
8. Go to checkout, fill delivery details and place a COD order.
9. Confirm the order number, products, total, address and Pending status.
10. Open My Orders and Order Details.
11. Log out and confirm protected pages redirect to login.

### 7.2 Admin flow

1. Log in with the admin account created in section 3.
2. Check dashboard statistics against actual database records.
3. Add, edit, toggle and (when safe) delete a category.
4. Add, edit, toggle availability, toggle featured and delete a product.
5. Upload a product image and verify it appears on the customer menu.
6. Open the customer order in Orders and update its status.
7. Verify the new status on the customer's My Orders page.
8. Mark COD payment as Paid when appropriate.
9. Submit a contact message as a customer, then read, mark and delete it in Messages.
10. Change website settings and verify the customer website reflects them.

### 7.3 Security checks

- Open any `admin/*.php` page while logged out — it must redirect to admin login.
- Open another customer's order URL — it must show "Order not found".
- Try submitting a form without a CSRF token — it must be rejected.
- Upload a `.php` file as a product image — it must be rejected.
- Verify no passwords appear in Customers or Order Details.

---

## 8. Image Assets

Sample category and product artwork is stored locally in `assets/images/food/` as SVG files, so the project displays correctly without an internet connection. Admin uploads are saved to:

- `uploads/products/`
- `uploads/categories/`

Uploaded files are validated by extension, MIME type and image header, limited to 2 MB, and renamed with a unique generated filename.

---

## 9. Troubleshooting

**Database connection error**

- Ensure MySQL is running in XAMPP.
- Ensure `tastybite_db` exists and `database.sql` was imported.
- Check `config/database.php` credentials.

**Pages show broken CSS/JS**

- Ensure Apache is running.
- Access the site through `http://localhost/FoodDelivery/`, not by double-clicking PHP files.

**Image upload fails**

- Ensure `uploads/products/` and `uploads/categories/` exist and are writable.
- Use JPG, PNG, WEBP or GIF under 2 MB.

**Login fails**

- For customers, register first.
- For admins, create the account with `setup-admin.php`.
- Passwords are stored with `password_hash()` and verified with `password_verify()`.

---

## 10. Scope

Included: COD ordering, cart, authentication, profile, orders, admin management, responsive UI, settings, image uploads, CSRF protection and prepared statements.

Not included in version 1: online payment gateways, UPI/cards, delivery partner panel, multi-vendor restaurants, mobile app, live chat or notification services.
