<div align="center">

# Workshop Management System

**A web application for managing an automotive workshop — from customer bookings to day-to-day administration.**

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![SCSS](https://img.shields.io/badge/SCSS-stylesheets-CC6699?style=for-the-badge&logo=sass&logoColor=white)
![PHPMailer](https://img.shields.io/badge/PHPMailer-email-2C3E50?style=for-the-badge&logo=maildotru&logoColor=white)

</div>

---

## Overview

Workshop Management System is a PHP application for automotive workshops. Customers can create accounts and book appointments online, while staff can manage bookings, users, and workshop settings through an administration panel.

## Features

| Customer experience | Workshop administration |
| --- | --- |
| Online appointment booking with available date and time slots | Dashboard with booking summaries and statistics |
| Customer account and personal panel | Booking and user management |
| Contact form with email delivery | Configurable opening hours, slot duration, and contact details |
| Appointment status updates | Separate `user` and `admin` roles |

## Tech Stack

- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** JavaScript, SCSS, and CSS
- **Email:** PHPMailer, managed with Composer
- **Local development:** XAMPP (or another PHP and MySQL environment)

## Requirements

- PHP 8.0 or later
- MySQL 5.7 or later
- Composer
- A local server environment, such as XAMPP on Windows

## Getting Started

### 1. Set up the project

Copy or clone the project into your server's document root (for XAMPP, this is usually `htdocs`), then start **Apache** and **MySQL**.

Install the PHP dependencies from the project directory:

```bash
composer install
```

### 2. Create and configure the database

Create a database named:

```text
system_zarzadzania_warsztatem
```

Configure the database connection in `db/database.php`, then create the required tables using the minimal schema below.

### 3. Open the application

For a project folder named `system_zarzadzania_warsztatem`, visit:

```text
http://localhost/system_zarzadzania_warsztatem/
```

## Minimal Database Schema

The following schema provides the tables and default settings needed by the application:

```sql
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  surname VARCHAR(100) DEFAULT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  reg_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  booking_date DATE NOT NULL,
  booking_time TIME NOT NULL,
  car_make VARCHAR(100) NOT NULL,
  car_model VARCHAR(100) NOT NULL,
  license_plate VARCHAR(30) NOT NULL,
  phone_number VARCHAR(50) NOT NULL,
  problem_description TEXT,
  status ENUM('pending','confirmed','completed','canceled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE shop_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value VARCHAR(255) NOT NULL
);

INSERT INTO shop_settings (setting_key, setting_value) VALUES
('start_hour', '09:00'),
('end_hour', '17:00'),
('slot_duration_minutes', '60');
```

## Creating an Admin Account

Register through the application, then grant the account administrator access in the database:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your_email@domain.com';
```

## Email Configuration

The contact form backend is `db/contact_bckend.php`. Configure valid SMTP settings before using email delivery:

- SMTP host (`Host`)
- SMTP username (`Username`)
- SMTP password (`Password`)
- Recipient address (`addAddress`)

## Project Structure

| Path | Purpose |
| --- | --- |
| `index.php` | Workshop landing page |
| `reservation.php` | Appointment booking form |
| `user-panel.php` | Customer panel |
| `admin-panel.php` | Administrator dashboard |
| `admin-bookings.php` | Booking management |
| `admin-users.php` | User management |
| `admin-settings.php` | Workshop settings |
| `api/` | AJAX endpoints |
| `db/` | Database connection and contact form backend |
| `components/` | Shared UI components |
| `js/` | Frontend behavior |
| `scss/` and `css/` | Stylesheets |

## Security

- CSRF tokens are validated on the server side.
- Passwords are stored using `password_hash()` and checked with `password_verify()`.
- Some endpoints require authentication and the administrator role.

## License

See the [`LICENSE`](LICENSE) file in the project root.
