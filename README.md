# StepStyle

StepStyle is a complete and responsive shoes e-commerce platform designed for customers to browse, search, purchase, and manage footwear products online. 
It also provides an admin panel for managing products, inventory, customers, orders, categories, brands, and discount coupons.
The project is built using PHP, MySQL, HTML, CSS, JavaScript, AJAX, PDO, and an MVC-style architecture.

## Main Features

Customer Features

* Secure user registration and login
* Browse available footwear products
* Search products by name, brand, or category
* Filter and sort products
* View complete product information
* Add products to cart
* Manage product quantities in the cart
* Add or remove products from the wishlist
* Apply available discount coupons
* Place orders through the checkout system
* View order history and order details
* Cancel eligible orders
* Manage profile and account settings
* Switch between dark and light themes

Admin Features

* Secure and separate admin authentication
* Dashboard with store statistics
* Add, edit, view, and delete products
* Manage product images, prices, stock, and status
* Manage product categories and brands
* Monitor available and low-stock products
* Update inventory manually
* View inventory activity logs
* Manage customer orders
* Update order delivery status
* Restore stock for cancelled, returned, or refunded orders
* View registered customers and their order history
* Create and manage discount coupons
* Use dark and light admin themes

## Key Characteristics

* Modern and user-friendly interface
* Fully responsive design
* Separate customer and administrator panels
* Database-driven content and account management
* Real-time cart updates using AJAX
* Secure database operations using PDO
* Role-based access control
* Input validation and output escaping
* CSRF protection for sensitive actions
* Password hashing for secure authentication
* Inventory tracking and stock management
* Transaction-based order processing
* Dark and light mode support

## Project Purpose

StepStyle is suitable for:

* Online shoe and footwear stores
* Small and medium footwear businesses
* Product, inventory, and order management
* Learning PHP and MySQL development
* Demonstrating full-stack development skills
* E-commerce portfolio and academic projects

## Technologies Used

Frontend: HTML5, CSS3, Vanilla JavaScript, AJAX, Font Awesome
Backend: PHP 8+, PDO
Database: MySQL / MariaDB
Development Tools: XAMPP, phpMyAdmin, Visual Studio Code, Git, GitHub

## Security

StepStyle includes prepared SQL statements, password hashing, session-based authentication, CSRF protection, role-based authorization, input validation, output escaping, secure file handling, and database transactions.

## Local Configuration

The application reads its database settings and base URL from environment
variables. Defaults are provided for a standard local XAMPP setup; configure
these variables before starting Apache if your MySQL credentials or project
URL differ:

* `STEPSTYLE_SITE_URL` (default: `http://localhost/StepStyle`)
* `STEPSTYLE_DB_HOST` (default: `127.0.0.1`)
* `STEPSTYLE_DB_PORT` (default: `3307` for the local XAMPP database)
* `STEPSTYLE_DB_NAME` (default: `stepstyle`)
* `STEPSTYLE_DB_USER` (default: `root`)
* `STEPSTYLE_DB_PASS` (default: empty)
* `STEPSTYLE_ADMIN_REGISTRATION_CODE` (required only to register an admin)

If the database connection fails, the detailed error is written to the PHP
error log while the browser receives a generic server error.

The admin registration page is disabled unless
`STEPSTYLE_ADMIN_REGISTRATION_CODE` is set to a private value in the server
environment. Do not commit this value to the repository.

## Local HTTPS (XAMPP)

For local HTTPS, set `STEPSTYLE_SITE_URL` to
`https://localhost/StepStyle` and configure the Apache SSL virtual host with
`ServerName localhost:443` and a valid localhost certificate. A local
development CA must be trusted by the developer's operating system. Keep the
CA private key and server private key on the local machine; never commit them.
For production, use a certificate issued for the deployed hostname by a
trusted certificate authority instead of a local development certificate.

## Deploy on Render

The repository includes a Docker-based Render Blueprint in `render.yaml`.
It creates a paid Docker web service and a 1 GB persistent disk for uploaded
images and PHP sessions. Check Render's current pricing before deploying.

StepStyle requires MySQL/MariaDB, so create an externally hosted MySQL
database that accepts connections from Render. Create an empty database and
import the schema only (this file contains no user or product rows):

```sh
mysql --host=DB_HOST --port=3306 --user=DB_USER --password DB_NAME < database/schema.sql
```

Deploy the Blueprint from the Render Dashboard. Provide the external database
host, database name, username, and password when prompted. The Blueprint uses
port 3306 by default; change `STEPSTYLE_DB_PORT` if your provider uses a
different port. `SITE_URL` defaults to Render's `RENDER_EXTERNAL_URL`; set
`STEPSTYLE_SITE_URL` in the service environment if you use a custom domain.
The admin registration code is generated by Render and can be found in the
service's environment settings. Register the first admin, then add products,
brands, and categories through the admin panel.

The Render disk preserves uploaded files and sessions across deploys. The
database is separate and must be backed up with your MySQL provider. Do not
put production credentials, local TLS certificates, or private keys in the
repository.
