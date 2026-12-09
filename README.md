# Design and Development of a Dynamic Web-Based Coastal Villa and Room Booking System

**IT1208 Web Technologies CA2 - 2026**  
**Project:** Serene Shores, Mirissa, Sri Lanka

## Overview

Serene Shores is a PHP and MySQL room-booking website. Guests browse rooms, search dates and guest counts, request a stay, and follow its status in My Bookings. If a guest signs in from a room booking link, the selected room, dates, and guest count resume on the booking form. Administrators manage rooms and review, confirm, or cancel requests.

## Features

- Home page with featured rooms, villa facilities, guest reviews, and a Mirissa map.
- Room catalogue filters for room type, nightly price, capacity, and facility text.
- Room details with accessible, keyboard-operable galleries and enlarged views. Local JPEG photographs provide the presentation covers and facility views, while the original SVG covers remain available as fallbacks and admin selections. The galleries work offline; new rooms can use a cover image alone.
- Date availability search. Pending requests may overlap; only confirmed bookings block dates. Check-out is exclusive, so another stay may check in on that date.
- Guest registration, sign-in, and role-based access. A room booking selection can resume after sign-in, including after creating an account.
- Booking form with a live nights and seasonal-price estimate. The server independently validates dates and availability and recalculates the amount from the current database rate and discount rule when the guest submits.
- Guest booking history, cancellation of pending requests, and reviews after a confirmed stay has ended.
- My Profile lets authenticated guests view and update their own name, email address, and phone number. Updates use server validation, PDO prepared statements, and CSRF protection; passwords and roles cannot be changed through this page.
- Admin dashboard, room management, and booking confirmation/cancellation with conflict checks.
- PDO prepared statements, CSRF protection, database constraints, and responsive styles.

## Requirements

- XAMPP with PHP **8.1 or later**, Apache, and MySQL or MariaDB.
- PHP extensions: **PDO MySQL** (`pdo_mysql`) for database access and **mbstring** for text-length validation. The project also uses PHP's standard session, JSON, password hashing, and filter functions.
- A modern browser. No package manager or build step is required.

## Install on XAMPP

1. Extract the project folder to `C:\xampp\htdocs\CoastalVilla`. The entry file should be `C:\xampp\htdocs\CoastalVilla\index.php`.
2. In XAMPP Control Panel, start Apache and MySQL. This project's current database connection uses MySQL on **port 3307**.
3. Open [phpMyAdmin](http://localhost/phpmyadmin/), choose **Import**, select `C:\xampp\htdocs\CoastalVilla\db_structure.sql`, and run the import once into a fresh project database. The SQL creates and selects `coastal_villa_db`, then creates its tables and demo records. Do not import it again over data you want to keep.
4. Copy `.env.example` to `.env` in the project root. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` to your private installation values. `config/database.php` reads this file; do not hardcode credentials in PHP. Use a dedicated database account with only SELECT, INSERT, UPDATE, and DELETE on the project database for normal operation; use a separate privileged account for the initial schema import. Keep `.env` and all database backups out of Git.
5. Open [http://localhost/CoastalVilla/](http://localhost/CoastalVilla/) in a browser.

The MySQL port in `.env` is for PHP-to-database connections. It is separate from the website address: Apache serves the site at `http://localhost/CoastalVilla/` (normally HTTP port 80). Changing the MySQL port does not change that URL. If Apache itself is configured to use another HTTP port, use that port in the browser address.

## Local pages

- [Home](http://localhost/CoastalVilla/)
- [Room catalogue](http://localhost/CoastalVilla/rooms.php)
- [Availability search](http://localhost/CoastalVilla/availability.php)
- [Registration](http://localhost/CoastalVilla/register.php)
- [Sign in](http://localhost/CoastalVilla/login.php)
- [My Bookings](http://localhost/CoastalVilla/my_bookings.php)
- [My Profile](http://localhost/CoastalVilla/profile.php) (guest sign-in required)
- [Admin dashboard](http://localhost/CoastalVilla/admin/dashboard.php)
- [Admin room management](http://localhost/CoastalVilla/admin/manage_rooms.php)
- [Admin booking management](http://localhost/CoastalVilla/admin/manage_bookings.php)

## First-time administrator setup

The distributed schema contains no users, bookings, or reviews. There are no default accounts or published passwords. Perform these steps only on your own installation; no live database changes are required for this source audit.

1. Keep the installation local or access restricted during setup. Configure the private root `.env`, and import `db_structure.sql` only into a fresh database. Never reimport over an existing installation.
2. Register your own account through `register.php` with a private email, name, contact number, and a unique password (8–72 bytes, including a letter and number). Registration always assigns `role = 'guest'`; PHP creates `password_hash` with `password_hash(..., PASSWORD_DEFAULT)`. Do not insert a plaintext password or reuse a distributed hash.
3. In a trusted local database console or phpMyAdmin, inspect the `users` table and identify your new account by its private email. Verify its numeric `user_id`, name, and current role. Promote only that verified account using the following template; replace the angle-bracket placeholder before execution:

   ```sql
   UPDATE users
   SET role = 'admin'
   WHERE user_id = <verified_numeric_user_id> AND role = 'guest';
   ```

4. Verify exactly one intended account was changed. Sign out, sign back in, and verify access to `admin/dashboard.php`. Keep other accounts as guests. Never expose a web-based role-promotion or administrator-bootstrap endpoint.
5. Keep the account details, password, password hash, database exports, and screenshots containing personal information private. Do not commit them to GitHub.

## Public repository and deployment checks

- `.env.example` contains placeholders only. The publishable SQL contains the schema, four fictional rooms, and two sample seasonal discounts; it contains no personal records or account hashes.
- Before committing, inspect `git diff --cached --name-only` and `git diff --cached`. `.env` files, private exports, backups, logs, keys, and local audit fixtures must be excluded. Only the reviewed `db_structure.sql` SQL file is allowed by `.gitignore`.
- Use HTTPS in production, disable PHP `display_errors`, and configure server-side login rate limiting before exposing authentication publicly. The application does not currently provide persistent login throttling or password recovery.
- Apache must honor `.htaccess` (`AllowOverride` with the required authorization and redirect directives). Other web servers need equivalent rules. Never deploy a directory containing private backups; deny access to dotfiles and SQL exports.
- Sessions use cookie-only strict mode, HttpOnly, SameSite=Lax, Secure on HTTPS, a 30-minute idle timeout, and a 12-hour absolute timeout. Every request rechecks an authenticated user's role against the database. Logout requires POST with a CSRF token.

## Try the system

1. As a guest, open Availability, choose available future dates and a guest count, search, then select a room. Sign in if prompted; the selected booking details should appear on the request form. Review the estimate and explicitly submit the request.
2. Sign in as the administrator, open Admin booking management, and confirm the pending request.
3. Return to the guest's My Bookings page and check that the same request now shows **Confirmed**.

Pending requests do not reserve dates, so separate guests may request overlapping stays. A confirmed stay blocks the nights from check-in up to, but not including, check-out. This allows the next guest to check in on the previous guest's check-out date. Choose available future dates for a new demonstration; the sample database may already contain different activity after use.

### Previously verified isolated test result

In a temporary project copy connected to a separate test database, Sunset Studio (room 4) was requested for **10-12 December 2026** (two nights) at **LKR 12,500 per night**. The subtotal was **LKR 25,000**, the seasonal discount was **10% / LKR 2,500**, and the final total was **LKR 22,500**. This is an isolated test result, not a claim about records in the current project database.

## Credits and offline use

- The Mirissa map is embedded from [OpenStreetMap](https://www.openstreetmap.org/) and needs an internet connection. Map data is credited to OpenStreetMap contributors.
- The stylesheet loads DM Sans and Playfair Display from [Google Fonts](https://fonts.google.com/). With no internet connection, the site uses its listed system-font fallbacks.
- Coastal and room photographs are local JPEG files in `images/home/` and `images/gallery/`. Original SVG room covers, the placeholder, and the Mirissa veranda illustration remain in `images/` for fallbacks, admin selections, and the booking-history empty state. The site has no external image or icon library; its small interface icons are inline SVG. These local images and booking interactions do not depend on internet access, but database-backed pages still require the local MySQL/MariaDB service.

### My contribution

I used the IT1208 assignment brief to identify what the website needed to demonstrate. I asked for the existing site to be compared with the assessment criteria and chose to work through the gaps one at a time in VS Code. I wanted the design to help guests make practical choices, such as finding where to book and seeing which facilities belong to each room.

I opened the website on my computer using XAMPP and shared a screenshot when the database connection failed. I also reported that the updated home page was not appearing in my browser. This feedback helped narrow down what needed to be checked on my setup.

After each change, I shared the Codex verification results for review before moving to the next task. One booking rule I focused on was the difference between an overlapping stay and a same-day changeover. In the Sunset Studio test, the results showed that another guest could check in on 12 December, the first guest’s checkout date, while the night of 11 December was already occupied.

## AI-use declaration

AI assistance was used to implement and refine website features, create the local SVG illustrations, support testing, and draft documentation. My contributions are described in the section above.
