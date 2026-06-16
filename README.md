# MBSP QR Attendance & Assessment System
### Phase 1 — Core Prototype

Web-based QR attendance system for MBSP. Replaces repeated Google Form entry by saving participant profiles.

---

## Setup

### 1. Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- Web server (Apache / Nginx / XAMPP / Laragon)

### 2. Database
```sql
mysql -u root -p < database/schema.sql
```

### 3. Configuration
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'qr_attendance');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'http://localhost/qr-attendance');
```

### 4. Create Admin User
Open in browser:
```
http://localhost/qr-attendance/setup.php
```
Default credentials created: `admin` / `Admin@MBSP2026`

**Delete `setup.php` after running.**

### 5. QR Code PNG (Optional)
By default, QR codes render in-browser via JavaScript. To also save PNG files:
1. Download phpqrcode from https://phpqrcode.sourceforge.net/
2. Place `qrlib.php` in `lib/phpqrcode/qrlib.php`

---

## Folder Structure
```
qr-attendance/
├── admin/              Admin panel pages
├── public/             Participant-facing pages (QR scan flow)
├── config/             Database connection
├── includes/           Shared: auth, functions, header, footer
├── assets/
│   ├── css/            Custom styles
│   ├── js/             app.js
│   └── qrcodes/        Saved QR PNG files
├── database/
│   └── schema.sql      Database schema
├── lib/phpqrcode/      (Optional) phpqrcode library
├── index.php           Root redirect
└── setup.php           One-time admin setup (delete after use)
```

---

## Phase 1 Features
- Admin login (username + password)
- Create attendance sessions with unique QR codes (`QR20260001`)
- QR code display (JavaScript) + optional PNG save
- Participant scan flow:
  - MBSP Staff: enter Staff ID → auto-load or register profile
  - External: enter email/phone → auto-load or register profile
- Attendance confirmation page (auto-filled details)
- Duplicate attendance prevention
- Admin attendance list per session

---

## Default Admin Credentials
| Field    | Value           |
|----------|-----------------|
| Username | `admin`         |
| Password | `Admin@MBSP2026`|

Change password via database after first login.

---

## Phase Roadmap
| Phase | Description |
|-------|-------------|
| 1 | Core prototype (this build) |
| 2 | Saved profile reuse + profile update |
| 3 | Assessment form + submission tracking |
| 4 | CSV export + reporting |
| 5 | Security hardening (CSRF, session timeout, audit log) |
| 6 | Pilot deployment |
| 7 | MBSP staff directory integration |
| 8 | Enhancements (email, WhatsApp, PDF, GPS, Laravel) |

---

*Majlis Bandaraya Seberang Perai (MBSP)*
