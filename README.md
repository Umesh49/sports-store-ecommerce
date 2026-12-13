# Sports Store

Full-stack sports gear e-commerce storefront featuring product catalog, wishlist, cart, and order tracking.

## Tech Stack

- HTML5
- CSS3
- PHP
- MySQL

## Key Features

- Admin dashboard for product and order management
- Shopping cart workflow
- Checkout and order processing
- User authentication (login & registration)
- Product wishlist support
- Contact and customer inquiry pages

## Local Setup (PHP & MySQL)

1. Clone the repository into your local PHP server root (e.g., `htdocs/` for XAMPP) or run PHP's built-in server.
2. Start Apache/PHP and MySQL.
3. Create `sports_store` and import `database.sql`.
4. Verify database host, username, password, and database name in `config.php`.
5. Open `index.php` in your browser (or run `php -S localhost:8000`).

## Static HTML Demo

A standalone static frontend version is available in [`demo-html/`](./demo-html/) and can be opened directly in a browser or hosted on GitHub Pages without PHP/MySQL.

## Project Structure

```text
sports-store-ecommerce/
├── demo-html/ (15 files)
├── includes/ (2 files)
├── styles/ (1 files)
├── about.php
├── admin.php
├── cart.php
├── checkout.php
├── config.php
├── contact.php
├── database.sql
├── index.php
├── login.php
├── logout.php
├── orders.php
├── product.php
├── products.php
├── profile.php
├── README.md
├── register.php
├── wishlist-check.php
├── wishlist-toggle.php
└── wishlist.php
```
