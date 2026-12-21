# Cybersecure Pet Ecommerce

Cybersecure Pet Ecommerce is a Symfony 7.4 pet store application for products, categories, cart and order management, adoption requests, donations, veterinary care, and administration.

## Features

- Product catalog with category, price, promotion, stock, and animal-type filters
- Session/cart cookie persistence and order confirmation
- Order history for customers and order approval/cancellation in the admin panel
- Adoption applications and administration
- Money, accessory, and food donations
- User registration and login with password validation
- Administration for users, products, categories, orders, donations, and adoption requests
- Chart.js dashboards for products, stock, and orders
- SQL-injection request filtering and Symfony CSRF protection
- SweetAlert2 confirmations and notifications

## Requirements

- PHP 8.2 or newer
- Composer
- MariaDB or MySQL
- Symfony CLI
- Node.js is not required for normal Symfony AssetMapper usage



## HTTPS

The project includes an HTTPS development script:

```powershell
composer run serve:https
```

This uses `var/certs/dev.p12`. The certificate is for local development and is not a public production certificate.

### Creating a local certificate

If the certificate is missing or invalid, install `mkcert` and create one for the local host:

```powershell
mkcert -install
mkcert -pkcs12 -p12-file var/certs/dev.p12 127.0.0.1 localhost
```

## Usage

### Customers

- Browse products without logging in.
- Log in or register before adding products to the cart.
- View and update the cart.
- Confirm an order request.
- View order history and order status.
- Submit adoption applications and donations after logging in.
- Access veterinary care publicly.

### Administrators

Administrators can access `/admin` and manage:

- Dashboard statistics and Chart.js charts
- Products
- Categories
- Users
- Orders
- Adoption requests
- Donations

Creating an initial administrator is performed through the application's database or a Symfony command/seed process. Never commit a real administrator password to the repository.

## Security

The application includes the following protections:

- Symfony Security firewall and role-based access control
- Password hashing through Symfony PasswordHasher
- CSRF tokens on forms and destructive actions
- Doctrine ORM/DBAL parameter binding
- SQL payload filtering 
- Protected admin routes 
- Protected cart, order, donation, and adoption request actions
- 7-day cart cookie persistence
- Secure, HTTP-only Symfony session cookie configuration




