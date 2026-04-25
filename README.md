# 🍽️ CaterPro — Catering Service Management System

A complete, production-ready catering management system built with PHP, MySQL, HTML, CSS, Bootstrap 5, and JavaScript.

---

## 📁 Project Structure

```
catering-system/
│
├── config/
│   └── db.php              ← DB connection + all helper functions
│
├── auth/
│   ├── login.php           ← Login page
│   ├── signup.php          ← Customer registration
│   └── logout.php          ← Session destroy
│
├── admin/
│   ├── dashboard.php       ← Admin dashboard + charts
│   ├── bookings.php        ← Full booking management
│   ├── menu.php            ← Menu items CRUD
│   ├── packages.php        ← Package CRUD
│   ├── users.php           ← User management
│   └── reports.php         ← Revenue & analytics
│
├── staff/
│   ├── dashboard.php       ← Staff overview
│   ├── bookings.php        ← View & update bookings
│   └── payments.php        ← Record payments
│
├── customer/
│   ├── dashboard.php       ← Customer overview
│   ├── menu.php            ← Browse menu
│   ├── booking.php         ← Create bookings (package or custom)
│   └── my_bookings.php     ← View/cancel own bookings
│
├── includes/
│   ├── header.php          ← Sidebar + topbar (shared layout)
│   └── footer.php          ← Closing tags + scripts
│
├── assets/
│   ├── css/app.css         ← Full dark-theme stylesheet
│   └── js/app.js           ← Sidebar toggle, search, confirm dialogs
│
├── database/
│   └── catering.sql        ← Full schema + sample data
│
└── index.php               ← Root redirect
```

---

## 👥 User Roles & Demo Accounts

| Role | Email | Password | Access |
|------|-------|----------|--------|
| **Admin** | admin@catering.com | password | Full system access |
| **Staff** | staff@catering.com | password | Bookings & payments |
| **Customer** | ali@example.com | password | Book & view orders |

---

## ⚙️ Phase-by-Phase Summary

| Phase | What Was Built |
|-------|---------------|
| 1 | Full MySQL schema with FK constraints |
| 2 | PDO connection + helpers (formatCurrency, statusBadge, flash messages, etc.) |
| 3 | Login, Signup, Logout with session management |
| 4 | Admin dashboard, bookings, menu, packages, users, reports |
| 5 | Customer booking (package & custom), menu browsing, my bookings |
| 6 | Staff dashboard, booking management, payment recording |
| 7 | Chart.js charts: revenue bars, event pie, monthly overview |
| 8 | Dark luxury UI with CSS variables, responsive sidebar, gold accents |

---

## 🚀 Installation on XAMPP (Localhost)

### Step 1 — Install XAMPP

1. Download from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Install and launch **XAMPP Control Panel**
3. Start **Apache** and **MySQL**

---

### Step 2 — Copy Project Files

1. Extract the project zip
2. Copy the entire `catering-system/` folder to:
   ```
   C:\xampp\htdocs\catering-system\    (Windows)
   /opt/lampp/htdocs/catering-system/  (Linux)
   /Applications/XAMPP/htdocs/         (macOS)
   ```

---

### Step 3 — Import the Database

**Option A: phpMyAdmin (recommended)**
1. Open browser → go to `http://localhost/phpmyadmin`
2. Click **New** → create database named `catering_system`
3. Select the `catering_system` database
4. Click **Import** tab → choose `database/catering.sql`
5. Click **Go**

**Option B: MySQL CLI**
```bash
mysql -u root -p
CREATE DATABASE catering_system;
USE catering_system;
SOURCE /path/to/catering-system/database/catering.sql;
```

---

### Step 4 — Configure Database

Open `config/db.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Your MySQL root password
define('DB_NAME', 'catering_system');
define('SITE_URL', 'http://localhost/catering-system');
```

---

### Step 5 — Run the Application

Open your browser and visit:
```
http://localhost/catering-system
```

You'll be redirected to the login page. Use any demo account above.

---

## 🔑 Key Features

### 🔐 Authentication
- Secure login with PHP `password_hash()` / `password_verify()`
- Role-based redirects (admin → admin panel, etc.)
- Session-based access control with `requireRole()` guards
- Signup for new customers with validation

### 📦 Booking System
- Choose between **Package booking** (per-guest pricing) or **Custom** (pick individual items)
- Real-time estimated total calculation with JavaScript
- Admin receives notification on new bookings

### 🍛 Menu System
- Individual items organized by categories
- Admin can add/edit/delete items & categories
- Package builder with min/max guest ranges
- Staff/customer can browse full menu

### 💳 Payment System
- Staff records payments against bookings
- Automatic payment status update (Pending → Partial → Paid)
- Payment history with method & reference tracking

### 📊 Dashboard & Reports
- Admin: live Chart.js bar + doughnut charts
- Revenue by event type progress bars
- Top customers by spending
- Most ordered menu items
- Monthly booking + revenue overlay chart

### 🔍 Search & Filter
- Instant search on bookings (by name, venue, ID)
- Filter by status, payment, event type
- Category-filtered menu browsing

---

## 🌐 Deployment on Free Hosting

### Option A: InfinityFree (infinityfree.net)

1. Register at [infinityfree.net](https://infinityfree.net)
2. Create a new hosting account (you get a subdomain like `yoursite.epizy.com`)
3. Open **File Manager** → navigate to `htdocs/`
4. Upload all project files
5. Go to **MySQL Databases** → create a new database
6. Note the **host, username, password, database name**
7. Update `config/db.php`:
   ```php
   define('DB_HOST', 'sql200.infinityfree.com'); // your host
   define('DB_USER', 'epiz_XXXXXXX');
   define('DB_PASS', 'yourpassword');
   define('DB_NAME', 'epiz_XXXXXXX_catering');
   define('SITE_URL', 'https://yoursite.epizy.com/catering-system');
   ```
8. Import `catering.sql` via **phpMyAdmin** in the control panel

### Option B: 000webhost (hostinger.com/free-hosting)

1. Register at [000webhost.com](https://000webhost.com)
2. Create a website → go to **File Manager**
3. Upload files to `public_html/`
4. Go to **Database** → create MySQL database
5. Use **phpMyAdmin** to import `catering.sql`
6. Update `config/db.php` with your database credentials
7. Set `SITE_URL` to your assigned domain

---

## ⚠️ Production Security Checklist

Before going live, do the following:

- [ ] Change all demo account passwords
- [ ] Set a strong MySQL password in `config/db.php`
- [ ] Enable HTTPS (SSL certificate)
- [ ] Set `PDO::ERRMODE_EXCEPTION` to log errors instead of displaying
- [ ] Add CSRF tokens to all POST forms
- [ ] Set `session.cookie_secure = true` in `php.ini`
- [ ] Set `session.cookie_httponly = true`
- [ ] Remove the demo pill buttons from `auth/login.php`

---

## 🛠️ Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons |
| Fonts | Google Fonts: Playfair Display + DM Sans |
| Charts | Chart.js 4.4 |
| Backend | PHP 8+ (Core, no frameworks) |
| Database | MySQL 5.7+ / MariaDB |
| Security | PDO prepared statements, bcrypt hashing |
| Server | Apache (XAMPP) |

---

## 📝 License

For educational/portfolio use. Feel free to extend!
"# catering_system_-db-project-" 
