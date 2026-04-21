# University Canteen Management System (Core PHP)

Simple beginner-friendly web project built with:
- Frontend: HTML, Tailwind CSS CDN, inline CSS, JavaScript
- Backend: Core procedural PHP (no framework)
- Database: MySQL

## Project Files

- `canteen_db.sql`
- `db.php`
- `index.php`
- `login.php`
- `register.php`
- `dashboard.php`
- `menu.php`
- `cart.php`
- `place_order.php`
- `orders.php`
- `admin.php`
- `staff.php`
- `feedback.php`
- `report.php`
- `logout.php`

## Features Included

- Landing page -> login page flow
- Student-only registration (`student_id`, `name`, `email`, `department`, `password`)
- Staff account creation by admin only
- Admin/staff/student login using their own table password
- Menu listing with image, price, stock, and availability
- Add-to-cart + place order
- Order states (`Pending`, `Preparing`, `Completed`)
- QR-like pickup code generation per order
- Smart queue estimate (`active_orders * 5 mins`)
- Crowd level badge (Low, Medium, High)
- Payment records
- Student order history + reorder
- Feedback and rating
- Admin dashboard with totals and revenue
- Menu CRUD from admin
- Daily sales report
- Inventory tracking
- Pre-order time slot
- Recommendation system using popular items

## How to Run in XAMPP

1. Copy project folder into:
   - `xampp/htdocs/UCMS`
2. Start **Apache** and **MySQL** in XAMPP control panel.
3. Open phpMyAdmin:
   - [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
4. Create/import database:
   - Click **Import**
   - Select `canteen_db.sql`
   - Run import
5. Open app:
   - [http://localhost/UCMS/index.php](http://localhost/UCMS/index.php)

## Demo Accounts

Demo actor records are already seeded in SQL.
- Admin: `admin@uni.com`
- Staff: `staff1@uni.com`
- Student: `alice@student.com`
- Demo password (all seeded accounts): `123456`

## Notes

- DB connection is in `db.php` (default XAMPP credentials: `root` + empty password).
- If your MySQL password is different, update `db.php`.
- Actor data is stored in separate tables only: `admins`, `staff`, and `students` (no `users` table).
- Passwords are stored in each actor table (`admins.password`, `staff.password`, `students.password`).
- QR pickup is implemented as a unique encoded order string, shown on the order page.
