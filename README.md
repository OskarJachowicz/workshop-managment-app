# Workshop Management System

A web application (PHP + MySQL + JavaScript) for managing an automotive workshop.
The project includes:

- workshop landing page,
- user registration and login,
- online appointment booking system,
- customer panel,
- administrator panel (booking, user, and settings management),
- contact form powered by PHPMailer.

## Key Features

- Online booking with date and time selection based on available slots.
- CSRF token protection for forms.
- Role separation: `user` and `admin`.
- Admin dashboard with booking summaries and statistics.
- Appointment status updates (`pending`, `confirmed`, `completed`, `canceled`).
- User account management in the admin panel.
- Configurable workshop settings (hours, slot duration, contact details).

## Technologies

- PHP
- MySQL
- JavaScript
- SCSS/CSS
- Composer + PHPMailer (email handling)

## Requirements

- PHP 8.0+
- MySQL 5.7+
- Composer
- Local server environment (e.g. XAMPP on Windows)

## Quick Start (XAMPP)

1. Clone or copy the project into the `htdocs` directory.
2. Start in XAMPP:
   - Apache
   - MySQL
3. Install PHP dependencies:

```bash
composer install
```

4. Create a database named:

```text
system_zarzadzania_warsztatem
```

5. Configure the database connection in `db/database.php`.
6. Import the tables (example SQL below).
7. Open the application in your browser:

```text
http://localhost/system_zarzadzania_warsztatem/
```
### Minimal SQL Schema

Below is the minimal schema required to run the application:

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

### Example Admin Account

The easiest way is to create an account via the registration form, then set its role to `admin` in the database:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your_email@domain.com';
```

## Email Configuration (PHPMailer)

The contact form backend is in `db/contact_bckend.php`.

Before use, configure valid SMTP credentials:

- `Host`
- `Username`
- `Password`
- recipient address (`addAddress`)

## Project Structure

- `index.php` - landing page
- `reservation.php` - appointment booking form
- `user-panel.php` - customer panel
- `admin-panel.php` - administrator dashboard
- `admin-bookings.php` - booking list and management
- `admin-users.php` - user list and editing
- `admin-settings.php` - workshop settings
- `api/` - AJAX endpoints
- `db/` - DB connection and contact backend
- `components/` - shared UI components
- `js/` - frontend logic
- `scss/` and `css/` - styles

## Security

- CSRF tokens are validated on the server side.
- Passwords are hashed with `password_hash()` and verified with `password_verify()`.
- Some endpoints require authentication and admin role.

## License

The project includes a `LICENSE` file in the root directory.
