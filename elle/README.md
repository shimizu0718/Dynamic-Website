# ÉLLE® — PHP + MySQL version

## Setup (XAMPP / WAMP / Laragon)
1. Copy the `elle` folder into `htdocs` (XAMPP) or `www` (WAMP).
2. Start **Apache** and **MySQL**.
3. Open phpMyAdmin → **Import** → choose `database/elle_db.sql` → Go. (Creates database `elle_db` with sample data.)
4. If your MySQL password is not empty, edit `includes/config.php`.
5. Open `http://localhost/elle/`.

## Accounts
| Role  | Email              | Password   |
|-------|--------------------|------------|
| Admin | admin@elle.com     | Admin@123  |
| User  | customer@elle.com  | User@1234  |

New users can also sign up at `register.php`.

## Requirement checklist
- Admin: edit website content (`admin/content.php`, `admin/products.php`), view users and remove users (`admin/users.php`), read inquiries / subscribers.
- User: sign up, sign in, edit own information and password (`account.php`).
- Website content: Home, About the company/owner, Products, Sign-In, Sign-Up, Inquiry by email (`contact.php`, saved in DB + sent with `mail()`).

## Checkout
Bag → Checkout (sign in / sign up required) → choose payment method (COD, GCash, Maya, Bank transfer) → order saved. Customers see `orders.php`; admin manages `admin/orders.php`. Payment instructions are editable in Admin → Website Content.

Already imported an older `elle_db.sql`? Import `database/update_orders.sql` once instead of re-importing everything.

## Database tables
`users`, `categories`, `products` (FK → categories), `site_content`, `inquiries` (FK → users), `subscribers`, `orders` (FK → users), `order_items` (FK → orders, products).

## Security
Prepared statements (PDO), `password_hash`, CSRF tokens, output escaping, role checks on every admin page.
