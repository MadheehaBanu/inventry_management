# Quick Start Guide for Windows

## Method 1: Using XAMPP (Recommended for Windows)

### Prerequisites
- Download and install [XAMPP](https://www.apachefriends.org/download.html)
- Make sure MySQL and Apache are running in XAMPP Control Panel

### Steps:

1. **Copy Project to XAMPP**
   - Copy the entire `invoice_management` folder to:
     ```
     C:\xampp\htdocs\invoice_management
     ```

2. **Configure Database**
   - Open `config/database.php` in a text editor
   - Default XAMPP settings should work:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');  // Empty for XAMPP default
     define('DB_NAME', 'invoice_management');
     ```

3. **Create Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Click "Import" tab
   - Choose file: `C:\xampp\htdocs\invoice_management\database\schema.sql`
   - Click "Go"

4. **Install Composer Dependencies** (for PDF)
   - Open Command Prompt
   - Navigate to project: `cd C:\xampp\htdocs\invoice_management`
   - Run: `composer install`
   - (If Composer not installed, download from https://getcomposer.org/)

5. **Access Application**
   - Open browser: http://localhost/invoice_management/login.php
   - Login: `admin` / `admin123`

---

## Method 2: Using WAMP

### Steps:

1. **Copy Project to WAMP**
   - Copy folder to: `C:\wamp64\www\invoice_management`

2. **Follow same steps as XAMPP** (steps 2-5 above)
   - Access via: http://localhost/invoice_management/login.php

---

## Method 3: Using PHP Built-in Server

### If you have PHP installed separately:

1. **Open Command Prompt** in project directory:
   ```cmd
   cd E:\invoice_management
   ```

2. **Start PHP Server**:
   ```cmd
   php -S localhost:8000
   ```

3. **Access Application**:
   - Open browser: http://localhost:8000/login.php
   - Login: `admin` / `admin123`

**Note**: Make sure MySQL is running separately if using this method.

---

## Quick Setup Checklist

- [ ] XAMPP/WAMP installed and running
- [ ] Project copied to `htdocs` or `www` folder
- [ ] Database credentials updated in `config/database.php`
- [ ] Database created (via phpMyAdmin or command line)
- [ ] Composer dependencies installed (`composer install`)
- [ ] Can access login page in browser
- [ ] Can login with admin/admin123

---

## Common Issues

### "Connection failed" Error
- Make sure MySQL is running in XAMPP/WAMP Control Panel
- Check database credentials in `config/database.php`
- Verify database `invoice_management` exists

### "Composer not found"
- Download Composer: https://getcomposer.org/Composer-Setup.exe
- Or skip PDF feature (print still works)

### "Page not found"
- Check URL: http://localhost/invoice_management/login.php
- Verify folder is in correct location (htdocs/www)
- Make sure Apache is running

---

## Default Login

- **Username**: admin
- **Password**: admin123

**Important**: Change password after first login!

