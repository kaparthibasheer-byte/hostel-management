# StayNest — Mini Hotel Booking Website

A beginner-friendly PHP + SQLite Hotel booking demo with a responsive guest website and a protected admin dashboard.

## Features
- Browse shared dorms and private rooms
- Filter entry point with check-in/check-out/guest fields
- Submit a booking request with guest details
- Automatic estimated total calculation
- Booking confirmation page and booking ID
- Admin login and booking status management (Pending / Confirmed / Cancelled)
- SQLite database auto-created and sample rooms seeded on first run
- Prepared SQL statements, HTML escaping, CSRF token checks and admin session protection

## Requirements
- PHP 8.0+ with PDO SQLite enabled
- XAMPP, Laragon, or PHP built-in development server

## Run on Windows (PowerShell)
1. Extract the ZIP.
2. Open PowerShell in the extracted `mini-Hotel-booking` folder.
3. Run:
   ```powershell
   php -S 127.0.0.1:8000
   ```
4. Open http://127.0.0.1:8000

## Admin demo
- Open http://127.0.0.1:8000/admin-login.php
- Demo password: `change-this-admin-password`

**Important:** Change the demo password in `admin-login.php` before deploying publicly. This is a learning/demo project: it does not process payments, verify room availability against overlapping reservations, send email, or provide production-grade account management. Do not use it to accept real payments or sensitive personal data without a proper security and availability implementation.

## Project structure
```text
mini-Hotel-booking/
├── assets/style.css
├── storage/              # SQLite database is created here automatically
├── config.php
├── index.php
├── book.php
├── confirmation.php
├── admin-login.php
├── admin.php
├── logout.php
└── README.md
```


## Guest booking status
Guests can open `status-check.php` and enter their Booking ID and booking email to see the latest status. Admins update the status from the protected admin dashboard. Available statuses: Pending, Contacted, Awaiting Advance, Confirmed, and Cancelled. This project records offline payment arrangements manually; it does not process or verify payments automatically.


## Deploy to Railway

This project includes a Dockerfile for Railway. Create a Railway project from the GitHub repository and deploy using the Dockerfile builder. Add a Railway Volume mounted at `/data`, then set these service variables:

- `APP_ENV=production`
- `STAYNEST_DATA_DIR=/data`
- `ADMIN_PASSWORD` = a strong private password chosen by the site owner

Railway supplies `PORT` automatically. The SQLite database is stored at `/data/Hotel.sqlite` on the persistent volume. Do not commit the SQLite database or share the admin password.
